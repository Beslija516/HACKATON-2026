<?php
// Has the AI read every upload that hasn't been read yet. Run after load.php: php backend/read-uploads.php
// Add --all to read every upload again.
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/vendor/autoload.php';
Flight::set('config', require __DIR__ . '/config.php');
Flight::path(__DIR__ . '/dao');
Flight::path(__DIR__ . '/services');

$all = in_array('--all', $argv, true);
foreach ((new UploadDao())->getAll() as $upload) {
    if ($upload['reading'] !== null && !$all) {
        continue;
    }
    $start = microtime(true);
    try {
        $reading = (new AiReaderService())->read($upload);
        (new UploadDao())->saveReading($upload['upload_id'], $reading);
        $unclear = array_column($reading['unclear'], 'field');
        printf("%s %.1fs %s\n", $upload['upload_id'], microtime(true) - $start, $unclear ? 'unclear: ' . implode(', ', $unclear) : 'clear');
    } catch (Throwable $e) {
        printf("%s FAILED, stays unread (needs a look): %s\n", $upload['upload_id'], $e->getMessage());
    }
}
