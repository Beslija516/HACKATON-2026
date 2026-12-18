<?php

// The types an uploader can pick: {"Hot Work Certificate": "safety", ...}
Flight::route('GET /api/certificate-types', function () {
    Flight::json((new CertificateTypeDao())->getCategories());
});

// Form fields: contractor_id, declared_type, image
Flight::route('POST /api/uploads', function () {
    $form = Flight::request()->data;
    try {
        Flight::json((new UploadService())->create($form->contractor_id, $form->declared_type, $_FILES['image'] ?? null), 201);
    } catch (InvalidArgumentException $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    }
});

// Have the AI read a document again
Flight::route('POST /api/uploads/@id/read', function (string $id) {
    $upload = (new UploadService())->read($id);
    $upload === null ? Flight::notFound() : Flight::json($upload);
});

Flight::route('GET /api/uploads/@id/image', function (string $id) {
    $upload = (new UploadDao())->getById($id);
    $path = $upload ? Flight::get('config')['uploads_dir'] . '/' . $upload['file'] : '';
    if (!is_file($path)) {
        Flight::notFound();
        return;
    }
    header('Content-Type: ' . mime_content_type($path));
    readfile($path);
    exit;
});
