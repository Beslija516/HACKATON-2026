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

// Demo profiles, marked as demo. Nobody can log in to them.
$fields = $db->query('SELECT name, work_field_id FROM work_fields')->fetchAll(PDO::FETCH_KEY_PAIR);
$standards = $db->query('SELECT name, standard_id FROM certificate_standards')->fetchAll(PDO::FETCH_KEY_PAIR);
$addUser = $db->prepare('INSERT INTO users (email, password_hash, account_type, name, bio, photo, city, work_mode, terms_accepted_at, demo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1)');
$addField = $db->prepare('INSERT INTO user_work_fields (user_id, work_field_id, years) VALUES (?, ?, ?)');
$addCertificate = $db->prepare('INSERT INTO user_certificates (user_id, title, work_field_id, standard_id, file, shared) VALUES (?, ?, ?, ?, ?, 1)');
$addProfile = function (string $photo, string $name, string $type, string $city, string $mode, string $field, int $years, string $bio, array $certificates)
    use ($db, $fields, $standards, $addUser, $addField, $addCertificate) {
    $password = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    $addUser->execute(["$photo@example.com", $password, $type, $name, $bio, "profiles/$photo.png", $city, $mode]);
    $id = $db->lastInsertId();
    $addField->execute([$id, $fields[$field], $years]);
    foreach ($certificates as $title => [$file, $standard]) {
        $addCertificate->execute([$id, $title, $fields[$field], $standard === null ? null : $standards[$standard], $file]);
    }
};

// The contractors, with their own certificates from the sample pack. City and years are made up.
$roleFields = [
    'Electrician' => 'Electrical Work',
    'Scaffolder' => 'Scaffolding and Work at Height',
    'Forklift operator' => 'Forklift and Plant Operation',
    'Welder' => 'Welding and Metalwork',
    'Site steward' => 'Event Management',
];
foreach (rows("$pack/contractors.csv") as $i => $r) {
    $certificates = [];
    foreach ($uploads as $upload) {
        if ($upload['contractor_id'] === $r['contractor_id']) {
            $certificates[$upload['declared_type']] ??= [basename($upload['file']), null];
        }
    }
    $addProfile(
        strtolower(str_replace(' ', '-', $r['full_name'])), $r['full_name'], $r['company'] === 'Volunteer' ? 'volunteer' : 'contractor',
        ['Sarajevo', 'Mostar', 'Tuzla', 'Zenica'][$i % 4], 'on_site', $roleFields[$r['role']] ?? 'Construction', 2 + $i,
        $r['company'] === 'Volunteer' ? 'I volunteer on site.' : "I work with {$r['company']}.", $certificates
    );
}
$people = require __DIR__ . '/demo_people.php';
foreach ($people as $person) {
    $person[8] = array_map(fn($certificate) => ["certificates/{$certificate[0]}.png", $certificate[1]], $person[8]);
    $addProfile(...$person);
}
echo 'Loaded ' . $db->query('SELECT COUNT(*) FROM users')->fetchColumn() . " demo profiles.\n";
