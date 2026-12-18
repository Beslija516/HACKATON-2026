<?php

Flight::route('POST /api/staff/login', function () {
    $data = Flight::request()->data->getData();
    $email = is_string($data['email'] ?? null) ? strtolower(trim($data['email'])) : '';
    $password = $data['password'] ?? null;
    $hash = Flight::get('config')['review_staff'][$email] ?? null;
    if (!$email || !is_string($hash) || !is_string($password) || !password_verify($password, $hash)) {
        Flight::jsonHalt(['error' => 'Invalid staff credentials.'], 401);
        return;
    }
    AuthService::startSession();
    session_regenerate_id(true);
    $_SESSION = ['staff_email' => $email, 'staff_version' => hash('sha256', $hash)];
    Flight::json(['ok' => true]);
});

Flight::route('GET /api/reviews/@id/image', function (string $id) {
    $upload = (new UploadDao())->getById($id);
    (new ImageService())->send($upload['file'] ?? null);
})->addMiddleware(new ReviewMiddleware());

Flight::route('GET /api/reviews', function () {
    Flight::json((new ContractorService())->reviewQueue());
})->addMiddleware(new ReviewMiddleware());


// Both return the contractor with the new status, reasons and documents.

// JSON, any of: fields, confirm, reject. ReviewService::review explains them.
// {"fields": {"holder_name": "Jonas Becker"}, "confirm": ["verified_by"]} or {"reject": "Not signed"}
Flight::route('POST /api/uploads/@id/review', function (string $id) {
    $contractor = (new ReviewService())->review($id, Flight::request()->data->getData());
    $contractor === null ? Flight::notFound() : Flight::json($contractor);
})->addMiddleware(new ReviewMiddleware());

// Undo the whole review of a document
Flight::route('DELETE /api/uploads/@id/review', function (string $id) {
    $contractor = (new ReviewService())->undo($id);
    $contractor === null ? Flight::notFound() : Flight::json($contractor);
})->addMiddleware(new ReviewMiddleware());
