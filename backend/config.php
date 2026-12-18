<?php
// All settings live here. Secrets come from backend/.env, or from the server's environment.
$env = is_file(__DIR__ . '/.env') ? parse_ini_file(__DIR__ . '/.env', false, INI_SCANNER_RAW) : [];
$get = fn(string $key, string $default = '') => $env[$key] ?? (getenv($key) ?: $default);

return [
    'review_staff' => json_decode($get('REVIEW_STAFF_JSON', '{}'), true),
    'today' => '2026-12-18',
    'uploads_dir' => __DIR__ . '/uploads',
    'db_host' => $get('DB_HOST', '127.0.0.1'),
    'db_port' => $get('DB_PORT', '3306'),
    'db_name' => $get('DB_NAME', 'certtrack'),
    'db_user' => $get('DB_USER', 'root'),
    'db_password' => $get('DB_PASSWORD'),
    'ai_api_key' => $get('AI_API_KEY'),
    'ai_model' => $get('AI_MODEL'),
];
