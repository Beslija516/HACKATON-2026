<?php

// Both return the contractor with the new status, reasons and documents.

// JSON, any of: fields, confirm, reject. ReviewService::review explains them.
// {"fields": {"holder_name": "Jonas Becker"}, "confirm": ["verified_by"]} or {"reject": "Not signed"}
Flight::route('POST /api/uploads/@id/review', function (string $id) {
    $contractor = (new ReviewService())->review($id, Flight::request()->data->getData());
    $contractor === null ? Flight::notFound() : Flight::json($contractor);
})->addMiddleware(new AuthMiddleware('company'));

// Undo the whole review of a document
Flight::route('DELETE /api/uploads/@id/review', function (string $id) {
    $contractor = (new ReviewService())->undo($id);
    $contractor === null ? Flight::notFound() : Flight::json($contractor);
})->addMiddleware(new AuthMiddleware('company'));
