<?php

class UploadDao extends BaseDao
{
    private const SELECT = 'SELECT u.*, r.reading FROM uploads u LEFT JOIN document_readings r ON r.upload_id = u.upload_id';

    public function getAll(): array
    {
        return array_map([$this, 'decode'], $this->query(self::SELECT . ' ORDER BY u.uploaded_at, u.upload_id')->fetchAll());
    }

    public function getById(string $id): ?array
    {
        $upload = $this->query(self::SELECT . ' WHERE u.upload_id = ?', [$id])->fetch();
        return $upload ? $this->decode($upload) : null;
    }

    public function nextId(): string
    {
        $last = $this->query('SELECT MAX(CAST(SUBSTRING(upload_id, 3) AS UNSIGNED)) FROM uploads')->fetchColumn();
        return 'U-' . ((int) $last + 1);
    }

    public function insert(string $id, string $contractorId, string $declaredType, string $file): void
    {
        $this->query(
            'INSERT INTO uploads (upload_id, contractor_id, declared_type, file, uploaded_at) VALUES (?, ?, ?, ?, NOW())',
            [$id, $contractorId, $declaredType, $file]
        );
    }

    public function saveReading(string $id, array $reading): void
    {
        $this->query(
            'REPLACE INTO document_readings (upload_id, reading) VALUES (?, ?)',
            [$id, json_encode($reading, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]
        );
    }

    private function decode(array $upload): array
    {
        $upload['reading'] = $upload['reading'] === null ? null : json_decode($upload['reading'], true);
        return $upload;
    }
}
