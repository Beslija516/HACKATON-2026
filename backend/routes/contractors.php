<?php

Flight::route('GET /api/contractors', function () {
    Flight::json((new ContractorService())->getAll());
});
