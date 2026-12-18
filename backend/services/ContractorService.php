<?php

class ContractorService
{
    /** Every contractor with status and reasons. */
    public function getAll(): array
    {
        $uploads = [];
        foreach ($this->uploads() as $upload) {
            $uploads[$upload['contractor_id']][] = $upload;
        }
        $status = $this->statusService();
        return array_map(
            fn($contractor) => $contractor + $status->check($contractor, $uploads[$contractor['contractor_id']] ?? []),
            (new ContractorDao())->getAll()
        );
    }

    public function reviewQueue(): array
    {
        $people = array_column((new ContractorDao())->getAll(), null, 'contractor_id');
        $status = $this->statusService();
        $queue = [];
        foreach ($this->uploads() as $document) {
            $person = $people[$document['contractor_id']] ?? null;
            if (!$person) continue;
            $reasons = $status->reviewReasons($person, $document);
            if ($reasons) {
                unset($document['file']);
                $queue[] = ['full_name' => $person['full_name'], 'document' => $document, 'reasons' => $reasons];
            }
        }
        return $queue;
    }

    /** One contractor with status, reasons and all their documents. */
    public function getById(string $id): ?array
    {
        $contractor = (new ContractorDao())->getById($id);
        if ($contractor === null) {
            return null;
        }
        $uploads = array_values(array_filter($this->uploads(), fn($u) => $u['contractor_id'] === $id));
        return $contractor + $this->statusService()->check($contractor, $uploads) + ['documents' => $uploads];
    }

    /** Every upload, with what reviewers decided already applied. */
    private function uploads(): array
    {
        return array_map([new ReviewService(), 'apply'], (new UploadDao())->getAll());
    }

    private function statusService(): StatusService
    {
        $types = new CertificateTypeDao();
        return new StatusService($types->getCategories(), $types->getRequirements(), Flight::get('config')['today']);
    }
}
