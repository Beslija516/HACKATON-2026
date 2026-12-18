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

    public function insert(int $userId, string $title, int $workFieldId, ?int $standardId, string $file): int
    {
        $this->query(
            'INSERT INTO user_certificates (user_id, title, work_field_id, standard_id, file, review_data)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$userId, $title, $workFieldId, $standardId, $file, json_encode(['reading' => null, 'review' => null])]
        );
        return (int) $this->db()->lastInsertId();
    }

    public function forReview(?int $id = null): ?array
    {
        $sql = 'SELECT c.*, u.name AS full_name, s.name AS standard FROM user_certificates c
                JOIN users u ON u.user_id = c.user_id
                LEFT JOIN certificate_standards s ON s.standard_id = c.standard_id
                WHERE c.review_data IS NOT NULL';
        if ($id === null) return $this->query($sql)->fetchAll();
        return $this->query($sql . ' AND c.certificate_id = ?', [$id])->fetch() ?: null;
    }

    public function saveCheck(array $row, array $doc, bool $checked): void
    {
        $data = json_encode(['reading' => $doc['reading'], 'review' => $doc['review']], JSON_THROW_ON_ERROR);
        $saved = $this->query(
            'UPDATE user_certificates SET review_data = ?, checked = ?
             WHERE certificate_id = ? AND BINARY review_data = BINARY ?',
            [$data, (int) $checked, $row['certificate_id'], $row['review_data']]
        );
        if (!$saved->rowCount() && json_decode($data, true) !== json_decode($row['review_data'], true)) {
            throw new InputException('This certificate changed. Reload before continuing.');
        }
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
