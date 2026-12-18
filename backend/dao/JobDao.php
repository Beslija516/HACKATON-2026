<?php

class JobDao extends BaseDao
{
    private const SELECT = 'SELECT j.*, f.name AS work_field, u.name AS company FROM jobs j
        JOIN work_fields f ON f.work_field_id = j.work_field_id
        JOIN users u ON u.user_id = j.user_id';

    /** $conditions is SQL => its values. The SQL comes from our code, never from the request. */
    public function find(array $conditions): array
    {
        $sql = self::SELECT . ' WHERE ' . implode(' AND ', array_keys($conditions)) . ' ORDER BY j.start_date, j.job_id';
        return array_map([$this, 'decode'], $this->query($sql, array_merge(...array_values($conditions)))->fetchAll());
    }

    public function getById(int $id): ?array
    {
        $job = $this->query(self::SELECT . ' WHERE j.job_id = ?', [$id])->fetch();
        return $job ? $this->decode($job) : null;
    }

    /** $job is column => value. The columns come from our code, never from the request. */
    public function insert(array $job): int
    {
        $columns = implode(', ', array_keys($job));
        $marks = implode(', ', array_fill(0, count($job), '?'));
        $this->query("INSERT INTO jobs ($columns) VALUES ($marks)", array_values($job));
        return (int) $this->db()->lastInsertId();
    }

    /** False if there is no such job or it belongs to another company. */
    public function delete(int $id, int $userId): bool
    {
        return $this->query('DELETE FROM jobs WHERE job_id = ? AND user_id = ?', [$id, $userId])->rowCount() > 0;
    }

    private function decode(array $job): array
    {
        $job['salary'] = $job['salary'] === null ? null : (float) $job['salary'];
        $job['required_certificates'] = json_decode($job['required_certificates'], true);
        return $job;
    }
}
