<?php
// Creates an admin login, or resets its password. Run it from the project folder:
//   php database/make-admin.php you@example.com YourPassword
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
[, $email, $pass] = $argv + [1 => '', 2 => ''];
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8 || strlen($pass) > 72) exit("Usage: php database/make-admin.php email password (8 to 72 characters)\n");
require __DIR__ . '/../inc/connect.php';
$db = db_connect();
$db->prepare('INSERT INTO admins (name, email, password) VALUES (?,?,?) ON DUPLICATE KEY UPDATE password = VALUES(password)')->execute(['Shop Admin', strtolower($email), password_hash($pass, PASSWORD_DEFAULT)]);
echo "Admin login saved.\n";
