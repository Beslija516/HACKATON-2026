<?php

class UserCertificateDao extends BaseDao
{
    public function getByUser(int $userId): array
    {
        return $this->query(
            'SELECT c.*, f.name AS work_field, s.name AS standard FROM user_certificates c
             JOIN work_fields f ON f.work_field_id = c.work_field_id
             LEFT JOIN certificate_standards s ON s.standard_id = c.standard_id
             WHERE c.user_id = ? ORDER BY c.certificate_id',
            [$userId]
        )->fetchAll();
    }

    /** Null if it doesn't exist or belongs to someone else. */
    public function getOwn(int $userId, int $id): ?array
    {
        return $this->query('SELECT * FROM user_certificates WHERE certificate_id = ? AND user_id = ?', [$id, $userId])->fetch() ?: null;
    }

    public function insert(int $userId, string $title, int $workFieldId, ?int $standardId, string $file): void
    {
        $this->query(
            'INSERT INTO user_certificates (user_id, title, work_field_id, standard_id, file) VALUES (?, ?, ?, ?, ?)',
            [$userId, $title, $workFieldId, $standardId, $file]
        );
    }

    public function setHidden(int $id, bool $hidden): void
    {
        $this->query('UPDATE user_certificates SET hidden = ? WHERE certificate_id = ?', [(int) $hidden, $id]);
    }

    public function setShared(int $id, bool $shared): void
    {
        $this->query('UPDATE user_certificates SET shared = ? WHERE certificate_id = ?', [(int) $shared, $id]);
    }

    public function delete(int $id): void
    {
        $this->query('DELETE FROM user_certificates WHERE certificate_id = ?', [$id]);
    }

    public function getStandards(): array
    {
        return $this->query('SELECT standard_id, name FROM certificate_standards ORDER BY name')->fetchAll();
    }
}
