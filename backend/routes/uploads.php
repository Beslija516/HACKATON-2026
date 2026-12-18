<?php

// The types an uploader can pick: {"Hot Work Certificate": "safety", ...}
Flight::route('GET /api/certificate-types', function () {
    Flight::json((new CertificateTypeDao())->getCategories());
})->addMiddleware(function () {
    // Review staff have their own sign-in, without a user account
    AuthService::startSession();
    $staff = isset($_SESSION['staff_email']);
    ($staff ? new ReviewMiddleware() : new AuthMiddleware(completeProfile: false))->before();
});

// Form fields: contractor_id, declared_type, image
Flight::route('POST /api/uploads', function () {
    $form = Flight::request()->data;
    Flight::json((new UploadService())->create($form->contractor_id, $form->declared_type, $_FILES['image'] ?? null), 201);
})->addMiddleware(new AuthMiddleware());

// Have the AI read a document again
Flight::route('POST /api/uploads/@id/read', function (string $id) {
    $upload = (new UploadService())->read($id);
    $upload === null ? Flight::notFound() : Flight::json($upload);
})->addMiddleware(new AuthMiddleware('company'));

Flight::route('GET /api/uploads/@id/image', function (string $id) {
    $upload = (new UploadDao())->getById($id);
    (new ImageService())->send($upload['file'] ?? null);
})->addMiddleware(new AuthMiddleware('company'));
