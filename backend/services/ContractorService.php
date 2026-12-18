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
