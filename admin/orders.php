<?php
require '_init.php';
$id = (int)($_GET['id'] ?? 0);
if (post('do') === 'status' && in_array(post('status'), ORDER_STATUSES, true)) { q('UPDATE orders SET status=? WHERE id=?', [post('status'), $id]); flash('Status changed to ' . post('status') . '.'); go('orders.php?id=' . $id); }
if (post('do') === 'delete') { q('DELETE FROM orders WHERE id=?', [(int)post('id')]); flash('Order deleted.'); go('orders.php'); }
if ($id) {
    $o = row('SELECT * FROM orders WHERE id=?', [$id]); if (!$o) { flash('That order was not found.', 'bad'); go('orders.php'); }
    admin_top('Order ' . $o['code'], '<button type="button" class="btn line" onclick="print()">Print</button>'); ?>
<div class="order-top"><div><span>Order total</span><b><?= rs($o['total']) ?></b></div><div><span>Placed</span><b><?= when($o['created_at']) ?></b></div>
<?php $flow = array_slice(ORDER_STATUSES, 0, 4); $at = array_search($o['status'], $flow, true); if ($at === false): ?><p class="cancelled">This order is cancelled</p><?php else: ?><ol class="steps"><?php foreach ($flow as $i => $x) echo '<li class="' . ($i <= $at ? 'done' : '') . '"' . ($i === $at ? ' aria-current="step"' : '') . '><i>' . ($i <= $at ? '✓' : $i + 1) . '</i>' . $x . '</li>'; ?></ol><?php endif ?></div>
<div class="cols"><section class="box"><h2>Items</h2><div class="scroll"><table><tr><th>Product</th><th>Pack</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Amount</th></tr>
<?php foreach (rows("SELECT i.*, (SELECT path FROM product_images WHERE product_id=i.product_id ORDER BY kind='closeup', sort, id LIMIT 1) pic FROM order_items i WHERE order_id=?", [$id]) as $i) echo '<tr><td><span class="item">' . ($i['pic'] ? '<img class="pic" src="' . src($i['pic']) . '" alt="">' : '') . '<b>' . e($i['name']) . '</b></span></td><td>' . e($i['size_label']) . '</td><td class="num">' . rs($i['price']) . '</td><td class="num">' . $i['qty'] . '</td><td class="num">' . rs($i['price'] * $i['qty']) . '</td></tr>'; ?>
<tr class="total"><td colspan="4">Total</td><td class="num"><?= rs($o['total']) ?></td></tr></table></div></section>
<section class="box"><h2>Customer</h2><p><b><?= e($o['name']) ?></b><br><?= e($o['address']) ?><br><?= e($o['city'] . ' ' . $o['pin']) ?></p>
<p class="links two-btn"><a class="btn line" href="tel:+91<?= e($o['phone']) ?>">Call <?= e(fmt_phone($o['phone'])) ?></a><a class="btn wa" target="_blank" rel="noopener" href="https://wa.me/91<?= e($o['phone']) ?>?text=<?= e(rawurlencode("Hello {$o['name']}, this is Kamal about your order {$o['code']}.")) ?>">WhatsApp</a></p>
<?php if ($o['note']) echo '<p class="cnote"><b>Customer note</b><br>' . nl2br(e($o['note'])) . '</p>'; ?>
<form method="post" class="stack noprint"><?= csrf() ?><input type="hidden" name="do" value="status"><label>Order status<select name="status"><?= opt(array_combine(ORDER_STATUSES, ORDER_STATUSES), $o['status']) ?></select></label><button class="btn">Save status</button></form></section></div>
<div class="noprint under"><a class="btn line" href="orders.php">Back to all orders</a><?= del_btn('delete', $id, 'order ' . $o['code']) ?></div>
<?php admin_end(); exit; }
$st = in_array($_GET['status'] ?? '', ORDER_STATUSES, true) ? $_GET['status'] : ''; $s = is_string($_GET['s'] ?? null) ? trim($_GET['s']) : '';
$w = 'WHERE (? = "" OR status = ?) AND (code LIKE ? OR name LIKE ? OR phone LIKE ?)'; $l = '%' . $s . '%'; $a = [$st, $st, $l, $l, $l];
$n = (int)val("SELECT COUNT(*) FROM orders $w", $a); $p = max(1, (int)($_GET['p'] ?? 1));
$list = rows("SELECT * FROM orders $w ORDER BY id DESC LIMIT 25 OFFSET " . ($p - 1) * 25, $a);
admin_top('Orders'); ?>
<form class="filters"><input type="search" name="s" placeholder="Order number, name or phone" aria-label="Search orders" value="<?= e($s) ?>"><select name="status" aria-label="Status"><?= opt(['' => 'All statuses'] + array_combine(ORDER_STATUSES, ORDER_STATUSES), $st) ?></select><button class="btn line">Filter</button></form>
<section class="box"><?php if (!$list) echo '<p class="empty">No orders found.</p>'; else { ?><div class="scroll"><table><tr><th>Order</th><th>Customer</th><th>Phone</th><th>City</th><th>Date</th><th>Status</th><th class="num">Total</th></tr>
<?php foreach ($list as $o) echo '<tr><td><a href="?id=' . $o['id'] . '">' . e($o['code']) . '</a></td><td>' . e($o['name']) . '</td><td>' . e(fmt_phone($o['phone'])) . '</td><td>' . e($o['city']) . '</td><td>' . when($o['created_at']) . '</td><td>' . badge($o['status']) . '</td><td class="num">' . rs($o['total']) . '</td></tr>'; ?></table></div><?php } ?></section>
<?= pager($n, 25, $p) ?><?php admin_end();
