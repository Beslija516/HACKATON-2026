<?php

class UploadService
{
    private const EXTENSIONS = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];

    /** Saves the image, then has the AI read it. Throws InvalidArgumentException if the input is wrong. */
    public function create(?string $contractorId, ?string $declaredType, ?array $image): array
    {
        if (!$contractorId || (new ContractorDao())->getById($contractorId) === null) {
            throw new InvalidArgumentException('Choose a contractor.');
        }
        if (!$declaredType || !isset((new CertificateTypeDao())->getCategories()[$declaredType])) {
            throw new InvalidArgumentException('Choose a certificate type.');
        }
        if (!is_string($image['tmp_name'] ?? null) || $image['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('The image is missing or too large.');
        }
        $extension = self::EXTENSIONS[mime_content_type($image['tmp_name'])] ?? null;
        if ($extension === null) {
            throw new InvalidArgumentException('The file must be a PNG, JPG or WebP image.');
        }

        $dao = new UploadDao();
        $id = $dao->nextId();
        if (!move_uploaded_file($image['tmp_name'], Flight::get('config')['uploads_dir'] . "/$id.$extension")) {
            throw new RuntimeException("Could not save the image for $id");
        }
        $dao->insert($id, $contractorId, $declaredType, "$id.$extension");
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
        return $dao->getById($id);
    }
}
