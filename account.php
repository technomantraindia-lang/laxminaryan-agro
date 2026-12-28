<?php
require 'inc/init.php';
$next = ($_GET['next'] ?? '') === 'checkout' ? 'checkout.php' : 'account.php';
$do = post('do'); $err = ''; $me = customer();
if ($do === 'logout') { unset($_SESSION['customer']); session_regenerate_id(true); flash('You are logged out.'); go('index.php'); }
if ($do === 'login' && !$me) {
    $phone = phone10(post('phone', 20)); $who = 'c' . $phone;
    if (too_many($who)) $err = 'Too many wrong tries. Please wait 15 minutes and try again.';
    else {
        $c = row('SELECT * FROM customers WHERE phone = ?', [$phone]);
        if ($c && password_verify((string)($_POST['password'] ?? ''), $c['password'])) {
            clear_attempts($who); session_regenerate_id(true); $_SESSION['customer'] = $c['id']; go($next);
        }
        failed_login($who); $err = 'The mobile number or password is not correct.';
    }
}
if ($do === 'register' && !$me) {
    $phone = phone10(post('phone', 20)); $pass = (string)($_POST['password'] ?? ''); $name = post('name', 100);
    if ($name === '') $err = 'Please enter your name.';
    elseif (!preg_match('/^[6-9]\d{9}$/', $phone)) $err = 'Enter a valid 10-digit mobile number.';
    elseif (strlen($pass) < 6 || strlen($pass) > 72) $err = 'Choose a password with 6 to 72 characters.';
    elseif (val('SELECT 1 FROM customers WHERE phone = ?', [$phone])) $err = 'This mobile number already has an account. Please log in.';
    else {
        q('INSERT INTO customers (name, phone, password) VALUES (?,?,?)', [$name, $phone, password_hash($pass, PASSWORD_DEFAULT)]);
        $id = $pdo->lastInsertId(); session_regenerate_id(true); $_SESSION['customer'] = (int)$id;
        flash('Welcome, ' . $name . '. Your account is ready.'); go($next);
    }
}
if ($me && $do === 'profile') {
    if (post('name') === '') flash('Please enter your name.', 'bad');
    elseif (post('pin') !== '' && !preg_match('/^\d{6}$/', post('pin'))) flash('The PIN code must have 6 digits.', 'bad');
    else { q('UPDATE customers SET name=?, address=?, city=?, pin=? WHERE id=?', [post('name', 100), post('address', 500), post('city', 100), post('pin', 6), $me['id']]); flash('Your details are saved.'); }
    go('account.php');
}
if ($me && $do === 'review') {
    $m = post('message', 600); $r = min(5, max(1, (int)post('rating')));
    if ($m === '') flash('Please write a few words for your review.', 'bad');
    elseif (val('SELECT COUNT(*) FROM testimonials WHERE customer_id = ? AND active = 0', [$me['id']]) >= 3) flash('Your earlier reviews are still waiting for approval.', 'bad');
    else { q('INSERT INTO testimonials (customer_id, name, city, rating, message, active) VALUES (?,?,?,?,?,0)', [$me['id'], $me['name'], $me['city'], $r, $m]); flash('Thank you. Your review will appear once the shop approves it.'); }
    go('account.php');
}
$page = 'account'; $title = $me ? 'My account' : 'Login';
require 'inc/header.php';
if (!$me): $reg = $do === 'register'; $action = 'account.php' . ($next === 'checkout.php' ? '?next=checkout' : ''); ?>
<div class="wrap auth">
  <div class="auth-pic"><img src="images/store/banner-pulses.webp" alt=""><h2>Your orders and address, saved in one place</h2></div>
  <div class="auth-box">
    <h1>Welcome to Kamal</h1>
    <?php if ($next === 'checkout.php') echo '<p>Log in or create an account to place your order. Your cart is safe.</p>'; ?>
    <?php if ($err) echo '<p class="note bad" role="alert">' . e($err) . '</p>'; ?>
    <div class="tabs"><button type="button" data-tab="login" aria-pressed="<?= $reg ? 'false' : 'true' ?>">Login</button><button type="button" data-tab="register" aria-pressed="<?= $reg ? 'true' : 'false' ?>">New account</button></div>
    <form method="post" action="<?= $action ?>" class="stack" id="tab-login" <?= $reg ? 'hidden' : '' ?>><?= csrf() ?><input type="hidden" name="do" value="login">
      <label>Mobile number<input name="phone" type="tel" autocomplete="tel" value="<?= e(post('phone')) ?>" required></label>
      <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
      <button class="btn full">Login</button></form>
    <form method="post" action="<?= $action ?>" class="stack" id="tab-register" <?= $reg ? '' : 'hidden' ?>><?= csrf() ?><input type="hidden" name="do" value="register">
      <label>Full name<input name="name" autocomplete="name" maxlength="100" value="<?= e(post('name')) ?>" required></label>
      <label>Mobile number<input name="phone" type="tel" autocomplete="tel" value="<?= e(post('phone')) ?>" required></label>
      <label>Password<input name="password" type="password" autocomplete="new-password" minlength="6" maxlength="72" required><small>At least 6 characters</small></label>
      <button class="btn full">Create account</button></form>
  </div>
</div>
<?php else: $orders = rows('SELECT * FROM orders WHERE customer_id = ? ORDER BY id DESC LIMIT 50', [$me['id']]); ?>
<div class="page-head"><div class="wrap acc-head"><div><h1>Hello, <?= e($me['name']) ?></h1><p>+91 <?= e(fmt_phone($me['phone'])) ?></p></div><form method="post"><?= csrf() ?><button class="btn line" name="do" value="logout">Log out</button></form></div></div>
<div class="wrap account">
  <section id="orders"><h2>My orders</h2>
  <?php if (!$orders): ?><div class="empty"><b>No orders yet</b><p>Orders you place will show here with their status.</p><a class="btn" href="products.php">Start shopping</a></div><?php endif ?>
  <?php foreach ($orders as $o): ?>
    <details class="order"><summary><span><b><?= e($o['code']) ?></b><small><?= date('j M Y', strtotime($o['created_at'])) ?></small></span><span class="st st-<?= strtolower($o['status']) ?>"><?= e($o['status']) ?></span><b><?= rs($o['total']) ?></b></summary>
    <ul><?php foreach (rows('SELECT * FROM order_items WHERE order_id = ?', [$o['id']]) as $i) echo '<li><span>' . $i['qty'] . ' x ' . e($i['name']) . ', ' . e($i['size_label']) . '</span><span>' . rs($i['price'] * $i['qty']) . '</span></li>'; ?></ul>
    <p>Deliver to: <?= e("{$o['address']}, {$o['city']} {$o['pin']}") ?></p></details>
  <?php endforeach ?>
  </section>
  <div>
  <section><h2>My details</h2><form method="post" class="stack"><?= csrf() ?><input type="hidden" name="do" value="profile">
    <label>Full name<input name="name" value="<?= e($me['name']) ?>" autocomplete="name" required></label>
    <label>Address<textarea name="address" rows="3" autocomplete="street-address"><?= e($me['address']) ?></textarea></label>
    <div class="two"><label>City<input name="city" value="<?= e($me['city']) ?>" autocomplete="address-level2"></label><label>PIN code<input name="pin" inputmode="numeric" maxlength="6" value="<?= e($me['pin']) ?>" autocomplete="postal-code"></label></div>
    <button class="btn">Save details</button></form></section>
  <section id="review"><h2>Write a review</h2><form method="post" class="stack"><?= csrf() ?><input type="hidden" name="do" value="review">
    <label>Rating<select name="rating"><option value="5">5 stars</option><option value="4">4 stars</option><option value="3">3 stars</option><option value="2">2 stars</option><option value="1">1 star</option></select></label>
    <label>Your review<textarea name="message" rows="4" maxlength="600" required></textarea></label>
    <button class="btn">Send review</button></form></section>
  </div>
</div>
<?php endif; require 'inc/footer.php';
