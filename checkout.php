<?php
require 'inc/init.php';
$me = customer();
if (!$me) go('account.php?next=checkout');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = ['name' => post('name', 100), 'phone' => phone10(post('phone', 20)), 'address' => post('address', 500), 'city' => post('city', 100), 'pin' => post('pin', 6), 'note' => post('note', 500)];
    // Prices always come from the database, never from the browser.
    $cart = json_decode((string)($_POST['cart'] ?? ''), true);
    $items = []; $total = 0; $gone = false;
    foreach (is_array($cart) ? array_slice($cart, 0, 100) : [] as $l) {
        $qty = min(999, max(0, (int)($l['q'] ?? 0)));
        if (!$qty) continue;
        $v = row('SELECT v.*, p.name FROM product_variants v JOIN products p ON p.id = v.product_id JOIN categories c ON c.id = p.category_id WHERE v.id = ? AND v.in_stock = 1 AND p.active = 1 AND c.active = 1', [(int)($l['v'] ?? 0)]);
        if (!$v) { $gone = true; continue; }
        $items[] = [$v, $qty]; $total += $v['price'] * $qty;
    }
    if ($gone) $err = 'Something in your cart is no longer available. Please check your cart and try again.';
    elseif (!$items) $err = 'Your cart is empty.';
    elseif ($f['name'] === '' || $f['address'] === '' || $f['city'] === '') $err = 'Please fill in your name, address and city.';
    elseif (!preg_match('/^\d{10}$/', $f['phone'])) $err = 'Enter a 10-digit mobile number.';
    elseif (!preg_match('/^\d{6}$/', $f['pin'])) $err = 'The PIN code must have 6 digits.';
    else {
        $pdo->beginTransaction();
        try {
            q('INSERT INTO orders (code, customer_id, name, phone, address, city, pin, note, total) VALUES (?,?,?,?,?,?,?,?,?)', ['tmp' . bin2hex(random_bytes(6)), $me['id'], $f['name'], $f['phone'], $f['address'], $f['city'], $f['pin'], $f['note'], $total]);
            $id = (int)$pdo->lastInsertId();
            $code = 'KML' . (1000 + $id);
            q('UPDATE orders SET code = ? WHERE id = ?', [$code, $id]);
            foreach ($items as [$v, $qty]) q('INSERT INTO order_items (order_id, product_id, name, size_label, price, qty) VALUES (?,?,?,?,?,?)', [$id, $v['product_id'], $v['name'], $v['size_label'], $v['price'], $qty]);
            q('UPDATE customers SET address = ?, city = ?, pin = ? WHERE id = ?', [$f['address'], $f['city'], $f['pin'], $me['id']]);
            $pdo->commit();
        } catch (Throwable $t) { $pdo->rollBack(); throw $t; }
        $_SESSION['clear_cart'] = true;
        go('checkout.php?done=' . $code);
    }
}
$done = is_string($_GET['done'] ?? null) ? row('SELECT * FROM orders WHERE code = ? AND customer_id = ?', [$_GET['done'], $me['id']]) : null;
$page = $done ? 'done' : 'checkout'; $title = $done ? 'Order placed' : 'Checkout';
require 'inc/header.php';
if ($done):
    $its = rows('SELECT * FROM order_items WHERE order_id = ?', [$done['id']]);
    $text = "Order {$done['code']}\n" . implode("\n", array_map(fn($i) => "{$i['qty']} x {$i['name']}, {$i['size_label']}", $its)) . "\nTotal: " . rs($done['total']) . "\n{$done['name']}, {$done['phone']}\n{$done['address']}, {$done['city']} {$done['pin']}"; ?>
<div class="wrap placed"><h1>Your order is placed</h1><p>Order number <b><?= e($done['code']) ?></b>, total <b><?= rs($done['total']) ?></b>. We will call you on <?= e(fmt_phone($done['phone'])) ?> to confirm the price and delivery.</p>
<div class="act"><a class="btn" href="account.php#orders">See my orders</a><a class="btn line" target="_blank" rel="noopener" href="https://wa.me/91<?= e(setting('whatsapp')) ?>?text=<?= e(rawurlencode($text)) ?>">Send on WhatsApp too</a></div></div>
<?php else: $v = fn($k, $d) => e($_SERVER['REQUEST_METHOD'] === 'POST' ? post($k, 500) : $d); ?>
<div class="page-head"><div class="wrap"><h1>Checkout</h1></div></div>
<form class="wrap checkout" method="post" id="checkout"><?= csrf() ?><input type="hidden" name="cart" id="cart-json">
  <div class="stack"><h2>Delivery address</h2>
    <?php if ($err) echo '<p class="note bad" role="alert">' . e($err) . '</p>'; ?>
    <div class="two"><label>Full name<input name="name" autocomplete="name" value="<?= $v('name', $me['name']) ?>" required></label>
    <label>Mobile number<input name="phone" type="tel" autocomplete="tel" value="<?= $v('phone', $me['phone']) ?>" required></label></div>
    <label>House no., street, area<textarea name="address" rows="3" autocomplete="street-address" required><?= $v('address', $me['address']) ?></textarea></label>
    <div class="two"><label>City or town<input name="city" autocomplete="address-level2" value="<?= $v('city', $me['city']) ?>" required></label>
    <label>PIN code<input name="pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" title="6 digits" autocomplete="postal-code" value="<?= $v('pin', $me['pin']) ?>" required></label></div>
    <label>Note for the shop (optional)<textarea name="note" rows="2"><?= $v('note', '') ?></textarea></label>
  </div>
  <aside class="sumbox"><h2>Your order</h2><div id="sum-list"></div>
    <button class="btn full" id="place">Place order</button><p>We call you to confirm the price and delivery. No online payment is taken.</p></aside>
</form>
<?php endif; require 'inc/footer.php';
