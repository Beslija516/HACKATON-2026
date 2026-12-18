<?php

class JobApplicationService
{
    private JobApplicationDao $applications;

    public function __construct()
    {
        $this->applications = new JobApplicationDao();
    }

    /** The job, with applied and certificate_check for this user. Null if there is no such job. */
    public function getJob(array $user, int $jobId): ?array
    {
        $job = (new JobDao())->getById($jobId);
        if ($job === null) {
            return null;
        }
        return $job + [
            'applied' => in_array($jobId, $this->applications->getJobIds($user['user_id']), true),
            'certificate_check' => $this->checkCertificates($job['required_certificates'], $user['user_id']),
        ];
    }

    public function apply(array $user, int $jobId, mixed $message): ?array
    {
        $job = $this->getJob($user, $jobId);
        if ($job === null) {
            return null;
        }
        if ($user['account_type'] === 'company') {
            throw new InputException('Company accounts cannot apply for jobs.');
        }
        if ($job['end_date'] < Flight::get('config')['today']) {
            throw new InputException('This job has already ended.');
        }
        if ($job['applied']) {
            throw new InputException('You have already applied for this job.');
        }
        $this->applications->insert($jobId, $user['user_id'], ProfileService::text($message, 500, 'message'));
        return ['applied' => true] + $job;
    }

    /** Each applicant's public profile, message and certificate_check. Null if the job isn't this company's. */
    public function getApplications(int $companyId, int $jobId): ?array
    {
        $job = (new JobDao())->getById($jobId);
        if ($job === null || $job['user_id'] !== $companyId) {
            return null;
        }
        $profiles = new ProfileService();
        return array_map(fn($application) => [
            'profile' => $profiles->getPublic($application['user_id']),
            'message' => $application['message'],
            'applied_at' => $application['created_at'],
            'certificate_check' => $this->checkCertificates($job['required_certificates'], $application['user_id']),
        ], $this->applications->getByJob($jobId));
    }

    /**
     * For each required certificate: 'missing', 'not_checked' (on the profile, but nobody has checked it) or 'checked'.
     * It matches only the certificate's exact name. Hidden certificates don't count.
     */
    private function checkCertificates(array $required, int $userId): array
    {
        $certificates = array_filter((new UserCertificateDao())->getByUser($userId), fn($c) => !$c['hidden']);
        return array_map(function ($name) use ($certificates) {
            $status = 'missing';
            foreach ($certificates as $certificate) {
                if ($certificate['standard'] === $name || mb_strtolower($certificate['title']) === mb_strtolower($name)) {
                    $status = $certificate['checked'] ? 'checked' : 'not_checked';
                    if ($status === 'checked') {
                        break;
                    }
                }
            }
            return ['certificate' => $name, 'status' => $status];
        }, $required);
    }
}
