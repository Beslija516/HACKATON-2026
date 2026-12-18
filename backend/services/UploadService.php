<?php

class UploadService
{
    /** Saves the image, then has the AI read it. Throws InputException if the input is wrong. */
    public function create(?string $contractorId, ?string $declaredType, ?array $image): array
    {
        if (!$contractorId || (new ContractorDao())->getById($contractorId) === null) {
            throw new InputException('Choose a contractor.');
        }
        if (!$declaredType || !isset((new CertificateTypeDao())->getCategories()[$declaredType])) {
            throw new InputException('Choose a certificate type.');
        }

        $dao = new UploadDao();
        $id = $dao->nextId();
        $file = (new ImageService())->save($image, $id);
        $dao->insert($id, $contractorId, $declaredType, $file);
        return $this->read($id);
    }

    /** If reading fails, the document stays unread, so the contractor needs a look. Nothing is made up. */
    public function read(string $id): ?array
    {
        $dao = new UploadDao();
        $upload = $dao->getById($id);
        if ($upload === null) {
            return null;
        }
        try {
            $dao->saveReading($id, (new AiReaderService())->read($upload));
        } catch (Throwable $e) {
            error_log((string) $e);
        }
        return (new ReviewService())->apply($dao->getById($id));
    }
}
