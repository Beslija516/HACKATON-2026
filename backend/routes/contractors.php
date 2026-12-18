<?php

// All contractors with status and reasons
Flight::route('GET /api/contractors', function () {
    Flight::json((new ContractorService())->getAll());
})->addMiddleware(new AuthMiddleware('company'));

// One contractor, also with their documents
Flight::route('GET /api/contractors/@id', function (string $id) {
    $contractor = (new ContractorService())->getById($id);
    $contractor === null ? Flight::notFound() : Flight::json($contractor);
})->addMiddleware(new AuthMiddleware('company'));
