<?php

// A profile certificate is not a contractor upload. Never match owners by name.
class ProfileReviewService
{
    private UserCertificateDao $dao;
    private StatusService $status;

    public function __construct()
    {
        $this->dao = new UserCertificateDao();
        $this->status = new StatusService((new CertificateTypeDao())->getCategories(), [], Flight::get('config')['today']);
    }

    private function document(array $row): array
    {
        $data = json_decode($row['review_data'], true, 512, JSON_THROW_ON_ERROR);
        return [
            'upload_id' => 'P-' . $row['certificate_id'],
            'contractor_id' => null,
            'declared_type' => $row['title'],
            'file' => $row['file'],
            'reading' => $data['reading'],
            'review' => $data['review'],
        ];
    }

    public function read(int $id): void
    {
        $row = $this->dao->forReview($id);
        if (!$row) return;
        $doc = $this->document($row);
        try {
            $doc['reading'] = (new AiReaderService())->read($doc);
        } catch (Throwable $error) {
            error_log('AI reading unavailable for profile certificate ' . $id);
        }
        $this->save($row, $doc);
    }

    private function save(array $row, array $doc): void
    {
        $effective = (new ReviewService())->apply($doc);
        $result = $this->status->profileCheck($row, $effective);
        $this->dao->saveCheck($row, $doc, $result['checked']);
    }

    public function currentCheck(array $row): array
    {
        $doc = (new ReviewService())->apply($this->document($row));
        return $this->status->profileCheck($row, $doc);
    }

    public function queue(): array
    {
        $cases = [];
        foreach ($this->dao->forReview() as $row) {
            $doc = (new ReviewService())->apply($this->document($row));
            $result = $this->status->profileCheck($row, $doc);
            if ($result['reasons']) {
                unset($doc['file']);
                $cases[] = ['full_name' => $row['full_name'], 'document' => $doc, 'reasons' => $result['reasons']];
            }
        }
        return $cases;
    }

    public function image(int $id): ?string
    {
        $row = $this->dao->forReview($id);
        if (!$row) return null;
        $doc = (new ReviewService())->apply($this->document($row));
        return $this->status->profileCheck($row, $doc)['reasons'] ? $row['file'] : null;
    }

    public function decide(int $id, ?array $data): ?array
    {
        $row = $this->dao->forReview($id);
        if (!$row) return null;
        $doc = $this->document($row);
        $service = new ReviewService();
        if ($data !== null && !$this->status->profileCheck($row, $service->apply($doc))['reasons']) {
            throw new InputException('This certificate is no longer pending.');
        }
        if ($data === null && $doc['review'] === null) {
            throw new InputException('There is no review to undo.');
        }
        $doc['review'] = $data === null ? null : $service->decision($doc, $data);
        $this->save($row, $doc);
        return ['ok' => true];
    }
}