<?php
require '_init.php';
$id = (int)($_GET['id'] ?? 0); $err = '';
$p = $id ? row('SELECT * FROM products WHERE id=?', [$id]) : ['name' => '', 'hindi' => '', 'about' => '', 'category_id' => 0, 'featured' => 0, 'active' => 1, 'sort' => 100];
if (!$p) { flash('That product was not found.', 'bad'); go('products.php'); }
$cats = array_column(rows('SELECT id, name FROM categories ORDER BY sort'), 'name', 'id');
$vars = $id ? rows('SELECT * FROM product_variants WHERE product_id=? ORDER BY kg, id', [$id]) : [];
$pics = $id ? rows('SELECT * FROM product_images WHERE product_id=? ORDER BY sort, id', [$id]) : [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['name' => 150, 'hindi' => 150, 'about' => 3000] as $k => $m) $p[$k] = post($k, $m);
    $p['category_id'] = (int)post('category_id'); $p['sort'] = (int)post('sort'); $p['featured'] = (int)isset($_POST['featured']); $p['active'] = (int)isset($_POST['active']);
    $new = []; $seen = []; $own = array_column($vars, 'id');
    foreach (is_array($_POST['v'] ?? null) ? $_POST['v'] : [] as $v) {
        if (!is_array($v) || trim((string)($v['amount'] ?? '')) === '') continue;
        $amt = (float)$v['amount']; $unit = ($v['unit'] ?? '') === 'g' ? 'g' : 'kg'; $price = $v['price'] ?? '';
        $label = rtrim(rtrim(number_format($amt, 3, '.', ''), '0'), '.') . ' ' . $unit;
        if ($amt <= 0 || $amt > 99999 || !is_numeric($price) || $price <= 0 || $price > 9999999) $err = 'Every pack size needs a weight and a price above zero.';
        if (isset($seen[$label])) $err = "The pack size $label is there twice.";
        $seen[$label] = 1;
        $new[] = ['id' => in_array((int)($v['id'] ?? 0), $own) ? (int)$v['id'] : 0, 'size_label' => $label, 'kg' => $unit === 'g' ? $amt / 1000 : $amt, 'price' => $price, 'in_stock' => (int)isset($v['stock'])];
    }
    $vars = $new;
    if ($p['name'] === '') $err = 'Enter a product name.';
    elseif (!isset($cats[$p['category_id']])) $err = 'Choose a category.';
    elseif (!$new && !$err) $err = 'Add at least one pack size with a price.';
    if (!$err) {
        $gone = []; $pdo->beginTransaction();
        if ($id) q('UPDATE products SET name=?, hindi=?, about=?, category_id=?, featured=?, active=?, sort=? WHERE id=?', [$p['name'], $p['hindi'], $p['about'], $p['category_id'], $p['featured'], $p['active'], $p['sort'], $id]);
        else { q('INSERT INTO products (name, hindi, about, category_id, featured, active, sort, slug) VALUES (?,?,?,?,?,?,?,?)', [$p['name'], $p['hindi'], $p['about'], $p['category_id'], $p['featured'], $p['active'], $p['sort'], slugify($p['name'], 'products', 0)]); $id = (int)$pdo->lastInsertId(); }
        foreach (array_diff($own, array_column($new, 'id')) as $x) q('DELETE FROM product_variants WHERE id=?', [$x]);
        foreach ($new as $v) {
            if ($v['id']) q('UPDATE product_variants SET size_label=?, kg=?, price=?, in_stock=? WHERE id=?', [$v['size_label'], $v['kg'], $v['price'], $v['in_stock'], $v['id']]);
            else q('INSERT INTO product_variants (product_id, size_label, kg, price, in_stock) VALUES (?,?,?,?,?)', [$id, $v['size_label'], $v['kg'], $v['price'], $v['in_stock']]);
        }
        $main = (int)post('main'); $ord = 2;
        foreach ($pics as $x) {
            $f = $_POST['pic'][$x['id']] ?? [];
            if (isset($f['del'])) { q('DELETE FROM product_images WHERE id=?', [$x['id']]); $gone[] = $x['path']; continue; }
            q('UPDATE product_images SET kind=?, sort=? WHERE id=?', [isset($f['close']) && $x['id'] != $main ? 'closeup' : 'pack', $x['id'] == $main ? 1 : $ord++, $x['id']]);
        }
        $up = $_FILES['photos'] ?? ['name' => []];
        foreach (array_slice(array_keys((array)$up['name']), 0, 20) as $i) {
            $path = save_picture(['tmp_name' => $up['tmp_name'][$i], 'size' => $up['size'][$i], 'error' => $up['error'][$i]]);
            if ($path === null) flash('"' . $up['name'][$i] . '" ' . BAD_PICTURE, 'bad');
            elseif ($path) q('INSERT INTO product_images (product_id, path, sort) VALUES (?,?,?)', [$id, $path, $ord++]);
        }
        $pdo->commit(); array_map('drop_picture', $gone);
        flash('Product saved.'); go('product-edit.php?id=' . $id);
    }
}
$vrow = function ($i, $v) { [$a, $u] = explode(' ', $v['size_label'] ?? ' kg'); return '<div class="vrow"><input type="hidden" name="v[' . $i . '][id]" value="' . ($v['id'] ?? 0) . '"><label>Weight<input name="v[' . $i . '][amount]" type="number" step="any" min="0" value="' . e($a) . '"></label><label>Unit<select name="v[' . $i . '][unit]">' . opt(['g' => 'g', 'kg' => 'kg'], $u) . '</select></label><label>Price (₹)<input name="v[' . $i . '][price]" type="number" step="0.01" min="0" value="' . e(isset($v['price']) ? (float)$v['price'] : '') . '"></label><label class="check"><input type="checkbox" name="v[' . $i . '][stock]"' . (($v['in_stock'] ?? 1) ? ' checked' : '') . '> In stock</label><button type="button" class="danger" data-drop>Remove</button></div>'; };
$url = $id ? '<a class="btn line" target="_blank" href="../product.php?id=' . e(val('SELECT slug FROM products WHERE id=?', [$id])) . '">View in shop</a>' : '';
admin_top($id ? 'Edit product' : 'Add product', $url); if ($err) echo '<p class="note bad" role="alert">' . e($err) . '</p>'; ?>
<form method="post" enctype="multipart/form-data" class="cols edit"><?= csrf() ?>
<div><section class="box stack"><h2>Details</h2>
<div class="two"><label>Product name<input name="name" maxlength="150" value="<?= e($p['name']) ?>" required></label><label>Hindi name<input name="hindi" lang="hi" maxlength="150" value="<?= e($p['hindi']) ?>"></label></div>
<label>Description<textarea name="about" rows="4"><?= e($p['about']) ?></textarea></label></section>
<section class="box"><h2>Pack sizes and prices</h2><div id="vars"><?php foreach ($vars ?: [[]] as $i => $v) echo $vrow($i, $v); ?></div><template id="vtpl"><?= $vrow('__', []) ?></template><button type="button" class="btn line" id="addvar">Add pack size</button></section>
<section class="box"><h2>Photos</h2><p class="mute">Add as many as you need. The main photo shows on product cards. Tick "Close-up" for a grain photo: it shows when a shopper points at the card.</p>
<?php if ($pics): ?><div class="photos"><?php foreach ($pics as $i => $x): ?><div><img src="<?= src($x['path']) ?>" alt="Photo <?= $i + 1 ?>"><label class="check"><input type="radio" name="main" value="<?= $x['id'] ?>" <?= $i ? '' : 'checked' ?>> Main photo</label><label class="check"><input type="checkbox" name="pic[<?= $x['id'] ?>][close]" <?= $x['kind'] === 'closeup' ? 'checked' : '' ?>> Close-up</label><label class="check red"><input type="checkbox" name="pic[<?= $x['id'] ?>][del]"> Delete</label></div><?php endforeach ?></div><?php endif ?>
<label class="drop">Choose photos<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-preview="#newpics"><small>JPG, PNG or WebP, up to <?= MAX_PICTURE_MB ?> MB each, 20 at a time</small></label><div class="photos" id="newpics"></div></section></div>
<div><section class="box stack"><h2>Publish</h2><label>Category<select name="category_id" required><?= opt(['' => 'Choose a category'] + $cats, $p['category_id'] ?: '') ?></select></label>
<label class="check"><input type="checkbox" name="active" <?= $p['active'] ? 'checked' : '' ?>> Show in shop</label><label class="check"><input type="checkbox" name="featured" <?= $p['featured'] ? 'checked' : '' ?>> Show on home page</label>
<label>Position<input type="number" name="sort" value="<?= e($p['sort']) ?>"><small>Smaller numbers come first</small></label><button class="btn">Save product</button><a href="products.php">Back to products</a></section></div></form>
<?php admin_end();
