<?php
require 'inc/init.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = post('fullname', 100); $phone = phone10(post('phone', 20)); $msg = post('message', 3000); $sub = post('subject');
    if ($name === '' || $msg === '') $err = 'Please fill in your name and message.';
    elseif (!preg_match('/^\d{10}$/', $phone)) $err = 'Enter a 10-digit phone number.';
    elseif (($_SESSION['last_enquiry'] ?? 0) > time() - 20) $err = 'Please wait a few seconds before sending another message.';
    else {
        q('INSERT INTO enquiries (name, phone, city, subject, message) VALUES (?,?,?,?,?)', [$name, $phone, post('city', 100), in_array($sub, SUBJECTS, true) ? $sub : SUBJECTS[0], $msg]);
        $_SESSION['last_enquiry'] = time();
        flash('Thank you. We have received your enquiry and will call you back.');
        go('contact.php');
    }
}
$page = 'contact'; $title = 'Contact Us';
$me = customer();
require 'inc/header.php'; ?>
<div class="page-head"><div class="wrap"><div class="crumb"><a href="index.php">Home</a> / Contact Us</div><h1>Contact Us</h1><p>Orders, bulk rates and dealer questions.</p></div></div>
<div class="wrap contact">
  <div><h2>Reach us</h2><?= social_links() ?>
    <div class="ci"><span>Phone</span><?php foreach (array_filter([setting('phone'), setting('phone2')]) as $p) echo '<a href="tel:+91' . e($p) . '">+91 ' . e(fmt_phone($p)) . '</a>'; ?></div>
    <div class="ci"><span>Email</span><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></div>
    <div class="ci"><span>Address</span><p><?= e(setting('company')) ?><br><?= nl2br(e(setting('address'))) ?></p></div>
    <?php if (setting('hours')): ?><div class="ci"><span>Hours</span><p><?= e(setting('hours')) ?></p></div><?php endif ?>
    <iframe title="Map" loading="lazy" src="https://www.google.com/maps?q=<?= e(rawurlencode(setting('map') ?: 'Sikar, Rajasthan')) ?>&output=embed"></iframe></div>
  <form class="form" id="enquiry" method="post" action="contact.php#enquiry"><?= csrf() ?>
    <h2 class="wide">Send an enquiry</h2>
    <p>Tell us what you need and we will call you back.</p>
    <?php if ($err) echo '<p class="note bad wide" role="alert">' . e($err) . '</p>'; ?>
    <div><label for="fullname">Full name</label><input id="fullname" name="fullname" autocomplete="name" maxlength="100" value="<?= e(post('fullname') ?: ($me['name'] ?? '')) ?>" required></div>
    <div><label for="phone">Phone number</label><input id="phone" name="phone" type="tel" autocomplete="tel" value="<?= e(post('phone') ?: ($me['phone'] ?? '')) ?>" required></div>
    <div><label for="city">City</label><input id="city" name="city" autocomplete="address-level2" value="<?= e(post('city') ?: ($me['city'] ?? '')) ?>"></div>
    <div><label for="subject">This is about</label><select id="subject" name="subject"><?php foreach (SUBJECTS as $s) echo '<option' . (post('subject') === $s ? ' selected' : '') . '>' . $s . '</option>'; ?></select></div>
    <div class="wide"><label for="message">Message</label><textarea id="message" name="message" maxlength="3000" required placeholder="Products, pack sizes and quantity"><?= e(post('message', 3000)) ?></textarea></div>
    <div class="wide"><button class="btn">Send enquiry</button></div>
  </form>
</div>
<?php require 'inc/footer.php';
