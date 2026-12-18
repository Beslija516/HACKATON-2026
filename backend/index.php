<?php
// PHP's built-in server sends every request here. Anything outside /api is a frontend file.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if (PHP_SAPI === 'cli-server') {
    if ($path !== '/api' && !str_starts_with($path, '/api/')) {
        return false;
    }
    $_SERVER['SCRIPT_NAME'] = '/index.php'; // otherwise Flight strips "/api" from the URL
} else {
    // Apache gets here through .htaccess. Flight needs the app's own address, without /backend.
    $_SERVER['SCRIPT_NAME'] = str_replace('/backend/index.php', '/index.php', $_SERVER['SCRIPT_NAME']);
}

require __DIR__ . '/vendor/autoload.php';

Flight::set('config', require __DIR__ . '/config.php');

// Classes load by name: ContractorDao is in dao/ContractorDao.php
Flight::path(__DIR__ . '/dao');
Flight::path(__DIR__ . '/services');
Flight::path(__DIR__ . '/middleware');

Flight::map('error', function (Throwable $e) {
    if ($e instanceof InputException) {
        Flight::jsonHalt(['error' => $e->getMessage()], 400);
    }
    error_log((string) $e);
    Flight::jsonHalt(['error' => 'Something went wrong on the server.'], 500);
});
Flight::map('notFound', function () {
    Flight::json(['error' => 'Not found'], 404);
});

// Every file in routes/ is loaded, so a new feature doesn't need a change here.
foreach (glob(__DIR__ . '/routes/*.php') as $file) {
    require $file;
}

Flight::start();
