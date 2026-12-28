<?php
// Database login. These are the XAMPP defaults.
// On live hosting, copy this array into inc/config.local.php with the real login.
// Git ignores that file, so the password never reaches GitHub.
if (is_file(__DIR__ . '/config.local.php')) return require __DIR__ . '/config.local.php';
return [
    'host' => '127.0.0.1',
    'name' => 'kamal_store',
    'user' => 'root',
    'pass' => '',
];
