<?php

class ImageService
{
    private const EXTENSIONS = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];

    /** Saves an uploaded image (from $_FILES) in uploads/ and returns its file name. */
    public function save(?array $image, ?string $name = null): string
    {
        if (!is_string($image['tmp_name'] ?? null) || $image['error'] !== UPLOAD_ERR_OK) {
            throw new InputException('The image is missing or too large.');
        }
        $extension = self::EXTENSIONS[mime_content_type($image['tmp_name'])] ?? null;
        if ($extension === null) {
            throw new InputException('The file must be a PNG, JPG or WebP image.');
        }
        $file = ($name ?? bin2hex(random_bytes(16))) . ".$extension";
        if (!move_uploaded_file($image['tmp_name'], $this->path($file))) {
            throw new RuntimeException("Could not save the image $file");
        }
        return $file;
    }

    public function delete(?string $file): void
    {
        if ($file !== null && is_file($this->path($file))) {
            unlink($this->path($file));
        }
    }

    public function send(?string $file): void
    {
        if ($file === null || !is_file($this->path($file))) {
            Flight::notFound();
            return;
        }
        header('Content-Type: ' . mime_content_type($this->path($file)));
        header('X-Content-Type-Options: nosniff');
        readfile($this->path($file));
        exit;
    }

    private function path(string $file): string
    {
        return Flight::get('config')['uploads_dir'] . '/' . $file;
    }
}
