<?php
// Loaded first by every admin page. Sends visitors who are not logged in to the login page.
require __DIR__ . '/../inc/init.php';
header('Cache-Control: no-store');
$admin = empty($_SESSION['admin']) ? null : row('SELECT * FROM admins WHERE id = ?', [$_SESSION['admin']]);
if (!$admin && basename($_SERVER['SCRIPT_NAME']) !== 'login.php') go('login.php');

function src(string $path): string { return $path === '' ? '' : e('../' . $path); }
function opt(array $list, $now): string { $h = ''; foreach ($list as $k => $v) $h .= '<option value="' . e($k) . '"' . ((string)$k === (string)$now ? ' selected' : '') . '>' . e($v) . '</option>'; return $h; }
function when(string $t): string { return date('j M Y, g:i a', strtotime($t)); }
function badge(string $s): string { return '<span class="st st-' . strtolower($s) . '">' . e($s) . '</span>'; }
function del_btn(string $do, int $id, string $what): string {
    return '<form method="post" class="inline" data-confirm="Delete ' . e($what) . '? This cannot be undone.">' . csrf() . '<input type="hidden" name="do" value="' . $do . '"><input type="hidden" name="id" value="' . $id . '"><button class="danger">Delete</button></form>';
}
define('MAX_PICTURE_MB', getenv('UPLOADS_IN_DB') ? 5 : 8); // a hosted database may refuse larger rows
// Saves one uploaded picture and returns its path, '' when nothing was sent, or null when the file is not acceptable.
function save_picture(?array $f): ?string {
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return '';
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > MAX_PICTURE_MB * 1024 * 1024 || !is_uploaded_file($f['tmp_name'])) return null;
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][@getimagesize($f['tmp_name'])['mime'] ?? ''] ?? null;
    if (!$ext) return null;
    $path = 'uploads/' . bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], ROOT . '/' . $path)) return null;
    if (getenv('UPLOADS_IN_DB')) q('INSERT INTO uploaded_files (path, data) VALUES (?,?)', [$path, file_get_contents(ROOT . '/' . $path)]);
    return $path;
}
const BAD_PICTURE = 'was not saved. Use a JPG, PNG or WebP picture up to ' . MAX_PICTURE_MB . ' MB.';
// Only removes files the admin uploaded, never the pictures that came with the site.
function drop_picture(string $path): void {
    if (!preg_match('#^uploads/[a-f0-9]{24}\.(jpg|png|webp)$#', $path)) return;
    if (is_file(ROOT . '/' . $path)) unlink(ROOT . '/' . $path);
    if (getenv('UPLOADS_IN_DB')) q('DELETE FROM uploaded_files WHERE path = ?', [$path]);
}
function slugify(string $name, string $table, int $id): string {
    $s = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-') ?: 'item';
    $s = substr($s, 0, 90); $try = $s; $n = 2;
    while (val("SELECT 1 FROM $table WHERE slug = ? AND id <> ?", [$try, $id])) $try = $s . '-' . $n++;
    return $try;
}
function pager(int $total, int $per, int $now): string {
    $n = (int)ceil($total / $per); if ($n < 2) return '';
    $h = '<nav class="pager" aria-label="Pages">'; $g = $_GET;
    for ($i = 1; $i <= $n; $i++) { $g['p'] = $i; $h .= '<a href="?' . e(http_build_query($g)) . '"' . ($i === $now ? ' aria-current="page"' : '') . '>' . $i . '</a>'; }
    return $h . '</nav>';
}
function admin_top(string $title, string $action = ''): void {
    global $admin;
    $new = (int)val("SELECT COUNT(*) FROM orders WHERE status = 'New'"); $unread = (int)val('SELECT COUNT(*) FROM enquiries WHERE is_read = 0');
    $wait = (int)val('SELECT COUNT(*) FROM testimonials WHERE active = 0');
    $menu = ['index.php' => ['Dashboard', 0], 'orders.php' => ['Orders', $new], 'products.php' => ['Products', 0], 'categories.php' => ['Categories', 0], 'banners.php' => ['Banners', 0],
        'testimonials.php' => ['Testimonials', $wait], 'enquiries.php' => ['Enquiries', $unread], 'customers.php' => ['Customers', 0], 'settings.php' => ['Settings', 0]];
    $here = basename($_SERVER['SCRIPT_NAME']); $here = $here === 'product-edit.php' ? 'products.php' : $here; ?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?= e($title) ?> | Kamal Admin</title><link rel="icon" href="../images/store/logo.png">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Mukta:wght@400;600;700;800&display=swap">
<link rel="stylesheet" href="admin.css?v=<?= filemtime(__DIR__ . '/admin.css') ?>"></head><body>
<aside class="menu" id="menu"><a class="brand" href="index.php"><img src="../images/store/logo.png" alt="Kamal admin"></a>
<nav aria-label="Admin"><?php foreach ($menu as $f => [$l, $n]) echo '<a href="' . $f . '"' . ($here === $f ? ' aria-current="page"' : '') . '>' . $l . ($n ? '<b>' . $n . '</b>' : '') . '</a>'; ?></nav>
<div class="foot"><a href="../index.php" target="_blank">View shop</a><form method="post" action="login.php"><?= csrf() ?><button name="do" value="logout">Log out</button></form></div></aside>
<main><header class="bar"><button type="button" id="burger" aria-controls="menu" aria-expanded="false">Menu</button><h1><?= e($title) ?></h1><?= $action ?></header>
<?= show_flash() ?>
<?php }
function admin_end(): void { echo '</main><script src="admin.js?v=' . filemtime(__DIR__ . '/admin.js') . '"></script></body></html>'; }
