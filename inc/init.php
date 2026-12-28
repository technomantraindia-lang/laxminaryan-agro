<?php
// Loaded first by every page: session, database, security and helpers.
declare(strict_types=1);
date_default_timezone_set('Asia/Kolkata');
session_name('kamal');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

const ROOT = __DIR__ . '/..';
const ORDER_STATUSES = ['New', 'Confirmed', 'Packed', 'Delivered', 'Cancelled'];
const SUBJECTS = ['Order', 'Bulk enquiry', 'Dealership', 'Product feedback'];

try {
    $c = require __DIR__ . '/config.php';
    $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+05:30'");
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    http_response_code(503);
    exit('<h1>The shop is not available right now</h1><p>The database could not be reached. Start MySQL in XAMPP and import database/kamal_store.sql in phpMyAdmin.</p>');
}

function q(string $sql, array $p = []): PDOStatement { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rs($n): string { // Indian digit grouping: 1,25,000
    $n = (string)(int)round((float)$n);
    if (strlen($n) > 3) $n = preg_replace('/\B(?=(\d{2})+$)/', ',', substr($n, 0, -3)) . ',' . substr($n, -3);
    return '₹' . $n;
}
function post(string $k, int $max = 255): string { $v = $_POST[$k] ?? ''; return is_string($v) ? mb_substr(trim($v), 0, $max) : ''; }
function phone10(string $s): string { $d = preg_replace('/\D/', '', $s); return strlen($d) > 10 && preg_match('/^(91|0)\d{10}$/', $d) ? substr($d, -10) : $d; }
function fmt_phone(string $p): string { return preg_replace('/^(\d{5})(\d{5})$/', '$1 $2', $p); }
function go(string $to): never { header('Location: ' . $to); exit; }
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function show_flash(): string {
    $h = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) $h .= '<p class="note ' . $t . '" role="status">' . e($m) . '</p>';
    unset($_SESSION['flash']);
    return $h;
}
function csrf(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(24));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '-', is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '')) {
    http_response_code(403);
    exit('<p>This form has expired. Please go back, reload the page and try again.</p>');
}

function setting(string $k): string {
    static $s = null;
    $s ??= array_column(rows('SELECT k, v FROM settings'), 'v', 'k');
    return $s[$k] ?? '';
}
function customer(): ?array {
    static $c = false;
    if ($c === false) $c = empty($_SESSION['customer']) ? null : row('SELECT * FROM customers WHERE id = ?', [$_SESSION['customer']]);
    return $c;
}

// Slow down password guessing: 8 wrong tries per login + address in 15 minutes.
function too_many(string $who): bool {
    q('DELETE FROM login_attempts WHERE tried_at < NOW() - INTERVAL 15 MINUTE');
    return val('SELECT COUNT(*) FROM login_attempts WHERE who = ?', [attempt_key($who)]) >= 8;
}
function attempt_key(string $who): string { return hash('sha256', $who . '|' . ($_SERVER['REMOTE_ADDR'] ?? '')); }
function failed_login(string $who): void { q('INSERT INTO login_attempts (who) VALUES (?)', [attempt_key($who)]); }
function clear_attempts(string $who): void { q('DELETE FROM login_attempts WHERE who = ?', [attempt_key($who)]); }

// Everything the storefront script needs, straight from the database.
function store_data(): array {
    $cats = [];
    foreach (rows('SELECT * FROM categories WHERE active = 1 ORDER BY sort, id') as $c)
        $cats[$c['id']] = ['slug' => $c['slug'], 'name' => $c['name'], 'hindi' => $c['hindi'], 'image' => $c['image']];
    $img = $var = [];
    foreach (rows('SELECT * FROM product_images ORDER BY sort, id') as $i) $img[$i['product_id']][] = ['src' => $i['path'], 'close' => $i['kind'] === 'closeup'];
    foreach (rows('SELECT * FROM product_variants ORDER BY kg, id') as $v)
        $var[$v['product_id']][] = ['id' => (int)$v['id'], 'size' => $v['size_label'], 'kg' => (float)$v['kg'], 'price' => (float)$v['price'], 'stock' => (bool)$v['in_stock']];
    $products = [];
    foreach (rows('SELECT * FROM products WHERE active = 1 ORDER BY sort, id') as $p) {
        if (!isset($cats[$p['category_id']], $var[$p['id']])) continue;
        $products[] = ['id' => $p['slug'], 'name' => $p['name'], 'hindi' => $p['hindi'], 'about' => $p['about'], 'cat' => $cats[$p['category_id']]['slug'],
            'featured' => (bool)$p['featured'], 'images' => $img[$p['id']] ?? [['src' => 'images/store/logo.png', 'close' => false]], 'variants' => $var[$p['id']]];
    }
    return ['cats' => array_values($cats), 'products' => $products];
}

function icon(string $n): string {
    $fill = [
        'whatsapp' => 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z',
        'facebook' => 'M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z',
    ];
    if (isset($fill[$n])) return '<svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="' . $fill[$n] . '"/></svg>';
    $line = [
        'instagram' => '<rect x="2.5" y="2.5" width="19" height="19" rx="5.5"/><circle cx="12" cy="12" r="4.5"/><circle cx="17.4" cy="6.6" r=".8" fill="currentColor"/>',
        'phone' => '<path d="M5 3h4l2 5-2.6 1.7a12 12 0 0 0 5.9 5.9L16 13l5 2v4a2 2 0 0 1-2.2 2A17 17 0 0 1 3 5.2 2 2 0 0 1 5 3Z"/>',
        'user' => '<circle cx="12" cy="8" r="4.2"/><path d="M3.8 21a8.3 8.3 0 0 1 16.4 0"/>',
        'cart' => '<path d="M2 3h3l2.6 12h11l2.4-8.6H6"/><circle cx="9" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/>',
    ];
    return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $line[$n] . '</svg>';
}
function social_links(): string {
    $l = [['phone', 'Call us', 'tel:+91' . setting('phone')], ['whatsapp', 'WhatsApp', 'https://wa.me/91' . setting('whatsapp')], ['facebook', 'Facebook', setting('facebook')], ['instagram', 'Instagram', setting('instagram')]];
    $h = '<div class="social">';
    foreach ($l as [$k, $label, $url]) {
        if ($url === '' || in_array($url, ['tel:+91', 'https://wa.me/91'], true)) continue;
        $h .= '<a class="' . $k . '" href="' . e($url) . '" aria-label="' . $label . '" title="' . $label . '"' . (str_starts_with($url, 'http') ? ' target="_blank" rel="noopener"' : '') . '>' . icon($k) . '</a>';
    }
    return $h . '</div>';
}
