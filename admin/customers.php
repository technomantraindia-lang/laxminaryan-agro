<?php
require '_init.php';
if (post('do') === 'password') {
    $x = row('SELECT * FROM customers WHERE id=?', [(int)post('id')]);
    if ($x) { $new = 'kamal' . random_int(10000, 99999); q('UPDATE customers SET password=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $x['id']]); flash("New password for {$x['name']}: $new. Tell the customer now, it is shown only once."); }
    go('customers.php');
}
if (post('do') === 'delete') { q('DELETE FROM customers WHERE id=?', [(int)post('id')]); flash('Customer deleted. Their orders are kept.'); go('customers.php'); }
$s = is_string($_GET['s'] ?? null) ? trim($_GET['s']) : ''; $a = ["%$s%", "%$s%", "%$s%"]; $w = 'WHERE name LIKE ? OR phone LIKE ? OR city LIKE ?';
$n = (int)val("SELECT COUNT(*) FROM customers $w", $a); $p = max(1, (int)($_GET['p'] ?? 1));
$list = rows("SELECT c.*, (SELECT COUNT(*) FROM orders WHERE customer_id=c.id) n, (SELECT COALESCE(SUM(total),0) FROM orders WHERE customer_id=c.id AND status<>'Cancelled') t FROM customers c $w ORDER BY id DESC LIMIT 25 OFFSET " . ($p - 1) * 25, $a);
admin_top('Customers'); ?>
<form class="filters"><input type="search" name="s" placeholder="Name, phone or city" aria-label="Search customers" value="<?= e($s) ?>"><button class="btn line">Search</button></form>
<section class="box"><?php if (!$list) echo '<p class="empty">No customers found.</p>'; else { ?><div class="scroll"><table><tr><th>Customer</th><th>Phone</th><th>Address</th><th class="num">Orders</th><th class="num">Value</th><th>Joined</th><th></th></tr>
<?php foreach ($list as $c) echo '<tr><td><b>' . e($c['name']) . '</b></td><td>' . e(fmt_phone($c['phone'])) . '</td><td class="long">' . e(trim($c['address'] . ', ' . $c['city'] . ' ' . $c['pin'], ', ')) . '</td><td class="num"><a href="orders.php?s=' . e($c['phone']) . '">' . $c['n'] . '</a></td><td class="num">' . rs($c['t']) . '</td><td>' . date('j M Y', strtotime($c['created_at'])) . '</td><td class="acts"><form method="post" class="inline" data-confirm="Set a new password for ' . e($c['name']) . '?">' . csrf() . '<input type="hidden" name="id" value="' . $c['id'] . '"><button class="link" name="do" value="password">New password</button></form>' . del_btn('delete', $c['id'], $c['name']) . '</td></tr>'; ?></table></div><?php } ?></section>
<?= pager($n, 25, $p) ?><?php admin_end();
