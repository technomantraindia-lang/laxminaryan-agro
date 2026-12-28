<?php
// Runs each time the Docker container starts. Creates the tables in an empty database,
// creates the first admin login, and puts uploaded photos back on the disk.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../inc/connect.php';
$say = function (string $m) { echo "[shop setup] $m\n"; };
$c = require __DIR__ . '/../inc/config.php';
if (!getenv('DB_HOST')) $say('DB_HOST is not set. Add the DB_ environment variables listed in README.md.');
try {
    try { $db = db_connect(); }
    catch (PDOException $e) {
        if (($e->errorInfo[1] ?? $e->getCode()) != 1049) throw $e; // 1049: database does not exist yet
        db_connect(false)->exec('CREATE DATABASE `' . str_replace('`', '', $c['name']) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $db = db_connect();
    }
    if (!$db->query("SHOW TABLES LIKE 'products'")->fetch()) {
        $say('Empty database: creating tables and the starting products.');
        $sql = preg_replace(['/^--.*$/m', '/^(CREATE DATABASE|USE|SET NAMES) .*$/m'], '', file_get_contents(__DIR__ . '/kamal_store.sql'));
        // Keeps order numbers in sequence on TiDB
        if (stripos($db->query('SELECT VERSION()')->fetchColumn(), 'tidb') !== false) $sql = str_replace('ENGINE=InnoDB', 'ENGINE=InnoDB AUTO_ID_CACHE 1', $sql);
        foreach (preg_split('/;\s*(?:\n|$)/', $sql) as $q) if (trim($q) !== '') $db->exec($q);
    }
    $db->exec('CREATE TABLE IF NOT EXISTS uploaded_files (path VARCHAR(100) PRIMARY KEY, data LONGBLOB NOT NULL) ENGINE=InnoDB');
    if (!$db->query('SELECT COUNT(*) FROM admins')->fetchColumn()) {
        $email = strtolower(trim((string)getenv('ADMIN_EMAIL'))); $pass = trim((string)getenv('ADMIN_PASSWORD'));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($pass) >= 8 && strlen($pass) <= 72) {
            $db->prepare('INSERT INTO admins (name, email, password) VALUES (?,?,?)')->execute(['Shop Admin', $email, password_hash($pass, PASSWORD_DEFAULT)]);
            $say('Admin login created.');
        } else $say('No admin login yet. Set ADMIN_EMAIL and ADMIN_PASSWORD (8 to 72 characters), then redeploy.');
    }
    $n = 0;
    foreach ($db->query('SELECT path FROM uploaded_files')->fetchAll(PDO::FETCH_COLUMN) as $p) {
        $to = __DIR__ . '/../' . $p;
        if (!preg_match('#^uploads/[a-f0-9]{24}\.(jpg|png|webp)$#', $p) || is_file($to)) continue;
        $s = $db->prepare('SELECT data FROM uploaded_files WHERE path = ?'); $s->execute([$p]);
        file_put_contents($to, $s->fetchColumn()); $n++;
    }
    $say("Database ready. $n photos restored.");
} catch (Throwable $e) {
    $say('FAILED: ' . $e->getMessage());
    exit(1);
}
