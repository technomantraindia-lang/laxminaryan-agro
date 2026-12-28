<?php
// Opens the database connection. Used by the site and by the scripts in database/.
function db_connect(bool $pickDatabase = true): PDO {
    $c = require __DIR__ . '/config.php';
    $o = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_TIMEOUT => 10];
    if (($c['driver'] ?? 'mysql') === 'sqlite') {
        $db = new PDO('sqlite:' . $c['sqlite_path'], null, null, $o);
        $db->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000;');
        return $db;
    }
    if (!empty($c['ssl_ca'])) { // encrypted, and the server's certificate is checked
        $ca = '/etc/ssl/certs/ca-certificates.crt';
        if ($c['ssl_ca'] !== 'system') {
            $pem = str_replace('\n', "\n", $c['ssl_ca']);
            $ca = sys_get_temp_dir() . '/db-ca-' . md5($pem) . '.pem';
            if (!is_file($ca)) file_put_contents($ca, $pem, LOCK_EX);
        }
        $o[PDO::MYSQL_ATTR_SSL_CA] = $ca;
        $o[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }
    $db = new PDO("mysql:host={$c['host']};port=" . ($c['port'] ?? 3306) . ($pickDatabase ? ";dbname={$c['name']}" : '') . ';charset=utf8mb4', $c['user'], $c['pass'], $o);
    $db->exec("SET time_zone = '+05:30', sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
    return $db;
}
