<?php

class UploadDao extends BaseDao
{
    private const SELECT = 'SELECT u.*, r.reading, v.review, v.reviewed_at FROM uploads u
        LEFT JOIN document_readings r ON r.upload_id = u.upload_id
        LEFT JOIN document_reviews v ON v.upload_id = u.upload_id';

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

    public function saveReview(string $id, array $review): void
    {
        $this->query(
            'REPLACE INTO document_reviews (upload_id, review, reviewed_at) VALUES (?, ?, NOW())',
            [$id, json_encode($review, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]
        );
    }

    public function deleteReview(string $id): void
    {
        $this->query('DELETE FROM document_reviews WHERE upload_id = ?', [$id]);
    }

    private function decode(array $upload): array
    {
        foreach (['reading', 'review'] as $column) {
            $upload[$column] = $upload[$column] === null ? null : json_decode($upload[$column], true);
        }
        return $upload;
    }
}
