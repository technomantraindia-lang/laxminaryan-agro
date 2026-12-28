<?php
require '_init.php';
if (post('do') === 'shop') {
    $bad = [];
    foreach (['company', 'address', 'hours', 'map'] as $k) $set[$k] = post($k, 300);
    foreach (['phone', 'phone2', 'whatsapp'] as $k) { $set[$k] = phone10(post($k, 20)); if ($set[$k] !== '' && strlen($set[$k]) !== 10) $bad[] = 'Phone numbers must have 10 digits.'; }
    $set['email'] = post('email'); if ($set['email'] !== '' && !filter_var($set['email'], FILTER_VALIDATE_EMAIL)) $bad[] = 'The shop email is not valid.';
    foreach (['facebook', 'instagram'] as $k) { $set[$k] = post($k); if ($set[$k] !== '' && !preg_match('#^https://#i', $set[$k])) $bad[] = 'Social links must start with https://'; }
    if ($bad) foreach (array_unique($bad) as $m) flash($m, 'bad');
    else { foreach ($set as $k => $v) q('REPLACE INTO settings (k, v) VALUES (?,?)', [$k, $v]); flash('Settings saved.'); }
    go('settings.php');
}
if (post('do') === 'login') {
    $email = strtolower(post('email', 190)); $new = (string)($_POST['new'] ?? '');
    if (!password_verify((string)($_POST['current'] ?? ''), $admin['password'])) flash('The current password is not correct.', 'bad');
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) flash('Enter a valid email.', 'bad');
    elseif ($new !== '' && (strlen($new) < 8 || strlen($new) > 72)) flash('The new password needs 8 to 72 characters.', 'bad');
    else { q('UPDATE admins SET name=?, email=?, password=? WHERE id=?', [post('name', 100) ?: 'Admin', $email, $new === '' ? $admin['password'] : password_hash($new, PASSWORD_DEFAULT), $admin['id']]); flash('Login details saved.'); }
    go('settings.php');
}
$f = fn($k, $l, $h = '', $t = 'text') => '<label>' . $l . '<input type="' . $t . '" name="' . $k . '" value="' . e(setting($k)) . '">' . ($h ? '<small>' . $h . '</small>' : '') . '</label>';
admin_top('Settings'); ?>
<div class="cols"><form method="post" class="box stack"><?= csrf() ?><input type="hidden" name="do" value="shop"><h2>Shop details</h2>
<?= $f('company', 'Company name') ?><label>Address<textarea name="address" rows="2"><?= e(setting('address')) ?></textarea></label><?= $f('map', 'Map location', 'Type the shop address as you would in Google Maps') . $f('hours', 'Opening hours', 'Example: Monday to Saturday, 9 am to 7 pm. Leave empty to hide.') ?>
<div class="two"><?= $f('phone', 'Phone', '', 'tel') . $f('phone2', 'Second phone', '', 'tel') . $f('whatsapp', 'WhatsApp number', '', 'tel') . $f('email', 'Email', '', 'email') ?></div>
<h2>Social media</h2><p class="mute">Paste your page links. An empty link hides that icon.</p><?= $f('facebook', 'Facebook') . $f('instagram', 'Instagram') ?><button class="btn">Save settings</button></form>
<form method="post" class="box stack"><?= csrf() ?><input type="hidden" name="do" value="login"><h2>Admin login</h2>
<label>Your name<input name="name" value="<?= e($admin['name']) ?>"></label><label>Login email<input type="email" name="email" value="<?= e($admin['email']) ?>" autocomplete="username" required></label><label>New password<input type="password" name="new" minlength="8" maxlength="72" autocomplete="new-password"><small>Leave empty to keep the current one</small></label><label>Current password<input type="password" name="current" autocomplete="current-password" required></label><button class="btn">Save login</button></form></div>
<?php admin_end();
