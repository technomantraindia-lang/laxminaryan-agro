<?php
require '_init.php';
if (post('do') === 'logout') { unset($_SESSION['admin']); session_regenerate_id(true); flash('You are logged out.'); go('login.php'); }
if ($admin) go('index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(post('email', 190)); $who = 'a' . $email;
    if (too_many($who)) $err = 'Too many wrong tries. Please wait 15 minutes and try again.';
    else {
        $a = row('SELECT * FROM admins WHERE email = ?', [$email]);
        if ($a && password_verify((string)($_POST['password'] ?? ''), $a['password'])) { clear_attempts($who); session_regenerate_id(true); $_SESSION['admin'] = $a['id']; go('index.php'); }
        failed_login($who); $err = 'The email or password is not correct.';
    }
} ?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Admin login | Kamal</title>
<link rel="icon" href="../images/store/logo.png"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Mukta:wght@400;600;700;800&display=swap"><link rel="stylesheet" href="admin.css?v=<?= filemtime(__DIR__ . '/admin.css') ?>"></head>
<body class="login"><form method="post" class="box stack"><?= csrf() ?><img src="../images/store/logo.png" alt="Kamal"><h1>Admin login</h1>
<?= show_flash() ?><?php if ($err) echo '<p class="note bad" role="alert">' . e($err) . '</p>'; ?>
<label>Email<input type="email" name="email" autocomplete="username" value="<?= e(post('email')) ?>" required autofocus></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required></label>
<button class="btn">Login</button><a href="../index.php">Back to shop</a></form></body></html>
