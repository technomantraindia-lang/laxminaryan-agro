<?php
// Database login, taken from the first of these that exists:
//   1. DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_SSL_CA environment variables (Render)
//   2. inc/config.local.php, which returns an array like the one below (ordinary hosting)
//   3. the XAMPP defaults
if (getenv('DB_HOST')) return [
    'host' => trim(getenv('DB_HOST')),
    'port' => (int)(getenv('DB_PORT') ?: 3306),
    'name' => trim(getenv('DB_NAME') ?: 'kamal_store'),
    'user' => trim((string)getenv('DB_USER')),
    'pass' => trim((string)getenv('DB_PASS')),
    'ssl_ca' => trim((string)getenv('DB_SSL_CA')), // "system", or the text of the provider's CA certificate
];
if (is_file(__DIR__ . '/config.local.php')) return require __DIR__ . '/config.local.php';
return [
    'host' => '127.0.0.1',
    'name' => 'kamal_store',
    'user' => 'root',
    'pass' => '',
];
