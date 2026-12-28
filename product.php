<?php
require 'inc/init.php';
$p = row('SELECT p.name, p.about FROM products p JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.active = 1 AND c.active = 1', [is_string($_GET['id'] ?? null) ? $_GET['id'] : '']);
if (!$p) { http_response_code(404); }
$page = 'product'; $title = $p['name'] ?? 'Product not found'; if ($p) $desc = $p['about'];
require 'inc/header.php';
if ($p): ?>
<div class="wrap pd" id="detail"></div>
<section class="block wrap"><div class="sec-head"><h2>More from this category</h2></div><div class="grid" id="related"></div></section>
<?php else: ?>
<div class="wrap"><div class="empty gap"><b>This product is not available</b><p>It may have been removed or renamed.</p><a class="btn" href="products.php">Browse products</a></div></div>
<?php endif; require 'inc/footer.php';
