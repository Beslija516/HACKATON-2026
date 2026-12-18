<?php

class JobService
{
    private const SALARY_PER = ['hour', 'day', 'month', 'job'];

    /**
     * Jobs that haven't ended. Filters, all optional: search, work_field_id, city, work_mode,
     * salary_per with min_salary, from and to (the job fits between these dates), user_id (one company's jobs).
     * applied says whether this user has applied.
     */
    public function search(int $userId, array $filters): array
    {
        $get = function (string $key) use ($filters): ?string {
            return ProfileService::text($filters[$key] ?? null, 100, str_replace('_', ' ', $key));
        };
        $conditions = ['j.end_date >= ?' => [Flight::get('config')['today']]];

        if (($search = $get('search')) !== null) {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $conditions['(j.title LIKE ? OR j.description LIKE ? OR f.name LIKE ? OR u.name LIKE ?)'] = [$like, $like, $like, $like];
        }
        foreach (['work_field_id', 'user_id'] as $key) {
            if (($id = $get($key)) !== null) {
                $conditions["j.$key = ?"] = [$this->number($id, 1, PHP_INT_MAX, str_replace('_', ' ', $key))];
            }
        }
        if (($city = $get('city')) !== null) {
            $conditions['j.city = ?'] = [$city];
        }
        if (($mode = $get('work_mode')) !== null) {
            $mode = $this->oneOf($mode, ProfileService::WORK_MODES, 'work mode');
            // A job that can be done both ways fits people who want either one.
            $conditions['j.work_mode IN (?, ?)'] = [$mode, 'both'];
        }
        if (($minimum = $get('min_salary')) !== null) {
            $conditions['j.salary >= ?'] = [$this->money($minimum)];
            $conditions['j.salary_per = ?'] = [$this->oneOf($get('salary_per'), self::SALARY_PER, 'salary period')];
        }
        if (($from = $get('from')) !== null) {
            $conditions['j.start_date >= ?'] = [$this->date($from, 'from date')];
        }
        if (($to = $get('to')) !== null) {
            $conditions['j.end_date <= ?'] = [$this->date($to, 'to date')];
        }
        $applied = (new JobApplicationDao())->getJobIds($userId);
        return array_map(
            fn($job) => $job + ['applied' => in_array($job['job_id'], $applied, true)],
            (new JobDao())->find($conditions)
        );
    }

    public function create(int $userId, array $data): array
    {
        $job = ['user_id' => $userId];
        foreach (['title' => 150, 'description' => 2000] as $key => $max) {
            $job[$key] = ProfileService::text($data[$key] ?? null, $max, $key) ?? throw new InputException("Enter a $key.");
        }
        $fieldId = filter_var($data['work_field_id'] ?? null, FILTER_VALIDATE_INT);
        if (!in_array($fieldId, array_column((new WorkFieldDao())->getAll(), 'work_field_id'), true)) {
            throw new InputException('Choose a field of work from the list.');
        }
        $job['work_field_id'] = $fieldId;

        $job['work_mode'] = $this->oneOf($data['work_mode'] ?? null, ProfileService::WORK_MODES, 'work mode');
        $job['city'] = ProfileService::text($data['city'] ?? null, 100, 'city');
        if ($job['city'] === null && $job['work_mode'] !== 'remote') {
            throw new InputException('Enter a city, or make the job remote.');
        }

        $job['start_date'] = $this->date($data['start_date'] ?? null, 'start date');
        $job['end_date'] = $this->date($data['end_date'] ?? null, 'end date');
        if ($job['start_date'] < Flight::get('config')['today'] || $job['end_date'] < $job['start_date']) {
            throw new InputException('The job cannot start in the past or end before it starts.');
        }
        $job['working_hours'] = ProfileService::text($data['working_hours'] ?? null, 100, 'working hours');

        $hasSalary = ($data['salary'] ?? '') !== '';
        $job['salary'] = $hasSalary ? $this->money($data['salary']) : null;
        $job['salary_per'] = $hasSalary ? $this->oneOf($data['salary_per'] ?? null, self::SALARY_PER, 'salary period') : null;
        $job['people_needed'] = $this->number($data['people_needed'] ?? 1, 1, 1000, 'number of people');

        $certificates = $data['required_certificates'] ?? [];
        $known = [
            ...array_keys((new CertificateTypeDao())->getCategories()),
            ...array_column((new UserCertificateDao())->getStandards(), 'name'),
        ];
        if (!is_array($certificates) || array_filter($certificates, fn($name) => !in_array($name, $known, true))) {
            throw new InputException('Choose the required certificates from the list.');
        }
        $job['required_certificates'] = json_encode(array_values(array_unique($certificates)), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        $dao = new JobDao();
        return $dao->getById($dao->insert($job));
    }

    private function date(mixed $value, string $label): string
    {
        $date = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InputException("The $label must be a real date, like 2026-12-18.");
        }
        return $value;
    }

    private function money(mixed $value): float
    {
        $value = filter_var($value, FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0, 'max_range' => 9999999]]);
        return $value === false ? throw new InputException('The salary must be a number.') : $value;
    }

    private function number(mixed $value, int $min, int $max, string $label): int
    {
        $value = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        return $value === false ? throw new InputException("The $label is not valid.") : $value;
    }

    private function oneOf(mixed $value, array $allowed, string $label): string
    {
        return in_array($value, $allowed, true) ? $value : throw new InputException("Choose a $label: " . implode(', ', $allowed) . '.');
    }
}
