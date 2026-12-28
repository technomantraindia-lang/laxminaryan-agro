<?php
require '_init.php';
$month = date('Y-m-01');
$tiles = [
    ['New orders', (int)val("SELECT COUNT(*) FROM orders WHERE status='New'"), 'orders.php?status=New'],
    ['Order value this month', rs(val("SELECT COALESCE(SUM(total),0) FROM orders WHERE status<>'Cancelled' AND created_at >= ?", [$month])), 'orders.php'],
    ['Active products', (int)val('SELECT COUNT(*) FROM products WHERE active=1'), 'products.php'],
    ['Customers', (int)val('SELECT COUNT(*) FROM customers'), 'customers.php'],
    ['Unread enquiries', (int)val('SELECT COUNT(*) FROM enquiries WHERE is_read=0'), 'enquiries.php'],
];
$by = array_column(rows("SELECT DATE(created_at) d, SUM(total) t, COUNT(*) n FROM orders WHERE status<>'Cancelled' AND created_at >= ? GROUP BY d", [date('Y-m-d', strtotime('-13 day'))]), null, 'd');
$days = []; for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $days[] = [$d, (float)($by[$d]['t'] ?? 0), (int)($by[$d]['n'] ?? 0)]; }
$max = max(array_column($days, 1));
$top = rows("SELECT i.name, SUM(i.qty) q, SUM(i.qty*i.price) t FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.status<>'Cancelled' GROUP BY i.name ORDER BY t DESC LIMIT 5");
$last = rows('SELECT * FROM orders ORDER BY id DESC LIMIT 6');
admin_top('Dashboard', '<a class="btn" href="product-edit.php">Add product</a>'); ?>
<div class="tiles"><?php foreach ($tiles as [$l, $n, $u]) echo "<a href=\"$u\"><span>$l</span><b>$n</b></a>"; ?></div>
<div class="cols">
<section class="box"><h2>Order value, last 14 days</h2>
<?php if ($max <= 0): ?><p class="empty">No orders in the last 14 days. New orders will show here.</p><?php else: ?>
<div class="chart" role="img" aria-label="Bar chart of order value for each of the last 14 days. The table below has the numbers."><span class="peak"><?= rs($max) ?></span>
<?php foreach ($days as $i => [$d, $t, $n]) echo '<div tabindex="0"><i style="height:' . round($t / $max * 100, 1) . '%"></i><em>' . date('j M', strtotime($d)) . '</em><span class="tip"><b>' . rs($t) . '</b>' . $n . ($n === 1 ? ' order' : ' orders') . ', ' . date('j M', strtotime($d)) . '</span></div>'; ?></div>
<details><summary>Show as table</summary><table><tr><th>Day</th><th class="num">Orders</th><th class="num">Value</th></tr><?php foreach (array_reverse($days) as [$d, $t, $n]) echo '<tr><td>' . date('j M Y', strtotime($d)) . '</td><td class="num">' . $n . '</td><td class="num">' . rs($t) . '</td></tr>'; ?></table></details>
<?php endif ?></section>
<section class="box"><h2>Top products</h2><?php if (!$top) echo '<p class="empty">Products appear here after the first order.</p>'; else { echo '<table><tr><th>Product</th><th class="num">Packs</th><th class="num">Value</th></tr>'; foreach ($top as $t) echo '<tr><td>' . e($t['name']) . '</td><td class="num">' . $t['q'] . '</td><td class="num">' . rs($t['t']) . '</td></tr>'; echo '</table>'; } ?></section>
</div>
<section class="box"><h2>Latest orders</h2><?php if (!$last) echo '<p class="empty">No orders yet.</p>'; else { ?><div class="scroll"><table><tr><th>Order</th><th>Customer</th><th>Date</th><th>Status</th><th class="num">Total</th></tr>
<?php foreach ($last as $o) echo '<tr><td><a href="orders.php?id=' . $o['id'] . '">' . e($o['code']) . '</a></td><td>' . e($o['name']) . '</td><td>' . when($o['created_at']) . '</td><td>' . badge($o['status']) . '</td><td class="num">' . rs($o['total']) . '</td></tr>'; ?></table></div><?php } ?></section>
<?php admin_end();
