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

// logs/error.log: everything that breaks. logs/info.log: one line per API request, never what was typed in.
date_default_timezone_set('Europe/Sarajevo');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/logs/error.log');
ini_set('zend.exception_ignore_args', '1'); // keeps passwords out of error.log
register_shutdown_function(function () use ($path) {
    $user = $_SESSION['user_id'] ?? 'none';
    $line = date('Y-m-d H:i:s') . " {$_SERVER['REQUEST_METHOD']} $path " . http_response_code() . " user=$user\n";
    file_put_contents(__DIR__ . '/logs/info.log', $line, FILE_APPEND | LOCK_EX);
});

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
