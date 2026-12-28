<?php
require '_init.php';
if (post('do') === 'delete') {
    $id = (int)post('id'); $pics = rows('SELECT path FROM product_images WHERE product_id=?', [$id]);
    q('DELETE FROM products WHERE id=?', [$id]); foreach ($pics as $x) drop_picture($x['path']);
    flash('Product deleted.'); go('products.php');
}
if (post('do') === 'toggle') { q('UPDATE products SET active = 1 - active WHERE id=?', [(int)post('id')]); flash('Product updated.'); go('products.php' . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING'])); }
$s = is_string($_GET['s'] ?? null) ? trim($_GET['s']) : ''; $cat = (int)($_GET['cat'] ?? 0);
$cats = array_column(rows('SELECT id, name FROM categories ORDER BY sort'), 'name', 'id');
$sizesByProduct = [];
foreach (rows('SELECT product_id, size_label FROM product_variants ORDER BY kg') as $v) $sizesByProduct[$v['product_id']][] = $v['size_label'];
$list = rows("SELECT p.*, (SELECT path FROM product_images WHERE product_id=p.id ORDER BY kind='closeup', sort, id LIMIT 1) pic, (SELECT COUNT(*) FROM product_images WHERE product_id=p.id) pics,
  (SELECT MIN(price) FROM product_variants WHERE product_id=p.id) low
  FROM products p WHERE (p.name LIKE ? OR p.hindi LIKE ?) AND (? = 0 OR p.category_id = ?) ORDER BY p.category_id, p.sort, p.id", ["%$s%", "%$s%", $cat, $cat]);
admin_top('Products', '<a class="btn" href="product-edit.php">Add product</a>'); ?>
<form class="filters"><input type="search" name="s" placeholder="Search products" aria-label="Search products" value="<?= e($s) ?>"><select name="cat" aria-label="Category"><?= opt([0 => 'All categories'] + $cats, $cat) ?></select><button class="btn line">Filter</button></form>
<section class="box"><?php if (!$list) echo '<p class="empty">No products found.</p>'; else { ?><div class="scroll"><table><tr><th>Photo</th><th>Product</th><th>Category</th><th>Packs</th><th class="num">From</th><th>Status</th><th></th></tr>
<?php foreach ($list as $p): $sizes = isset($sizesByProduct[$p['id']]) ? implode(', ', $sizesByProduct[$p['id']]) : null; ?><tr><td><?php if ($p['pic']): ?><img class="pic" src="<?= src($p['pic']) ?>" alt=""><?php endif ?></td><td><a href="product-edit.php?id=<?= $p['id'] ?>"><?= e($p['name']) ?></a><small><?= $p['pics'] ?> photos<?= $p['featured'] ? ', on home page' : '' ?></small></td><td><?= e($cats[$p['category_id']]) ?></td><td><?= e($sizes ?? 'None') ?></td><td class="num"><?= $p['low'] === null ? '' : rs($p['low']) ?></td>
<td><form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="pill <?= $p['active'] ? 'on' : '' ?>" name="do" value="toggle" title="Click to change"><?= $p['active'] ? 'Visible' : 'Hidden' ?></button></form></td>
<td class="acts"><a href="product-edit.php?id=<?= $p['id'] ?>">Edit</a><?= del_btn('delete', $p['id'], $p['name']) ?></td></tr><?php endforeach ?></table></div><?php } ?></section>
<?php admin_end();
