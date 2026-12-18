<?php
// Resets the database and loads sample-pack/. Run from anywhere: php backend/db/load.php
if (PHP_SAPI !== 'cli') {
    exit;
}

$config = require __DIR__ . '/../config.php';
$pack = __DIR__ . '/../../sample-pack';

$db = new PDO(
    "mysql:host={$config['db_host']};port={$config['db_port']};charset=utf8mb4",
    $config['db_user'],
    $config['db_password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$db->exec("CREATE DATABASE IF NOT EXISTS `{$config['db_name']}` CHARACTER SET utf8mb4");
$db->exec("USE `{$config['db_name']}`");
foreach (explode(';', file_get_contents(__DIR__ . '/schema.sql')) as $sql) {
    if (trim($sql) !== '') {
        $db->exec($sql);
    }
}

function rows(string $path): array
{
    $file = fopen($path, 'r');
    $header = fgetcsv($file, null, ',', '"', '');
    $rows = [];
    while (($line = fgetcsv($file, null, ',', '"', '')) !== false) {
        if ($line !== [null]) {
            $rows[] = array_combine($header, array_map(fn($v) => trim($v) === '' ? null : trim($v), $line));
        }
    }
    return $rows;
}

$insert = $db->prepare('INSERT INTO contractors (contractor_id, full_name, company, role, start_date) VALUES (?, ?, ?, ?, ?)');
foreach (rows("$pack/contractors.csv") as $r) {
    $insert->execute([$r['contractor_id'], $r['full_name'], $r['company'], $r['role'], $r['start_date']]);
}

$insert = $db->prepare('INSERT INTO certificate_types (certificate_type, category) VALUES (?, ?)');
foreach (rows("$pack/certificate_types.csv") as $r) {
    $insert->execute([$r['certificate_type'], $r['category']]);
}

$insert = $db->prepare('INSERT INTO role_requirements (role, certificate_type) VALUES (?, ?)');
foreach (rows("$pack/roles.csv") as $r) {
    foreach (explode(';', $r['required_certificates']) as $type) {
        $insert->execute([$r['role'], trim($type)]);
    }
}

$insert = $db->prepare('INSERT INTO uploads (upload_id, contractor_id, declared_type, file, uploaded_at) VALUES (?, ?, ?, ?, ?)');
$uploads = rows("$pack/uploads.csv");
foreach ($uploads as $r) {
    $name = basename($r['file']);
    if (!copy("$pack/{$r['file']}", "{$config['uploads_dir']}/$name")) {
        exit("Could not copy {$r['file']}\n");
    }
    $insert->execute([$r['upload_id'], $r['contractor_id'], $r['declared_type'], $name, $r['uploaded_at']]);
}

echo 'Loaded ' . $db->query('SELECT COUNT(*) FROM contractors')->fetchColumn() . ' contractors and ' . count($uploads) . " uploads.\n";
