<?php

class JobApplicationDao extends BaseDao
{
    /** The jobs this user has applied for. */
    public function getJobIds(int $userId): array
    {
        return $this->query('SELECT job_id FROM job_applications WHERE user_id = ?', [$userId])->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getByJob(int $jobId): array
    {
        return $this->query(
            'SELECT user_id, message, created_at FROM job_applications WHERE job_id = ? ORDER BY created_at, user_id',
            [$jobId]
        )->fetchAll();
    }

    public function insert(int $jobId, int $userId, ?string $message): void
    {
        $this->query('INSERT INTO job_applications (job_id, user_id, message) VALUES (?, ?, ?)', [$jobId, $userId, $message]);
    }

    /** False if this user hadn't applied. */
    public function delete(int $jobId, int $userId): bool
    {
        return $this->query('DELETE FROM job_applications WHERE job_id = ? AND user_id = ?', [$jobId, $userId])->rowCount() > 0;
    }
}
