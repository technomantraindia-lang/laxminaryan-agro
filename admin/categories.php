<?php
require '_init.php';
$id = (int)($_GET['id'] ?? 0);
if (post('do') === 'delete') {
    $x = (int)post('id');
    if (val('SELECT COUNT(*) FROM products WHERE category_id=?', [$x])) flash('This category still has products. Move or delete them first.', 'bad');
    elseif ($c = row('SELECT * FROM categories WHERE id=?', [$x])) { q('DELETE FROM categories WHERE id=?', [$x]); drop_picture($c['image']); flash('Category deleted.'); }
    go('categories.php');
}
if (post('do') === 'save') {
    $old = $id ? row('SELECT * FROM categories WHERE id=?', [$id]) : null; $name = post('name', 100); $pic = save_picture($_FILES['image'] ?? null);
    if ($name === '' || ($id && !$old)) { flash('Enter a category name.', 'bad'); go('categories.php'); }
    if ($pic === null) flash('The picture ' . BAD_PICTURE, 'bad');
    $d = [$name, post('hindi', 100), (int)post('sort'), (int)isset($_POST['active']), $pic ?: ($old['image'] ?? '')];
    if ($old) { q('UPDATE categories SET name=?, hindi=?, sort=?, active=?, image=? WHERE id=?', [...$d, $id]); if ($pic) drop_picture($old['image']); }
    else q('INSERT INTO categories (name, hindi, sort, active, image, slug) VALUES (?,?,?,?,?,?)', [...$d, slugify($name, 'categories', 0)]);
    flash('Category saved.'); go('categories.php');
}
$c = ($id ? row('SELECT * FROM categories WHERE id=?', [$id]) : null) ?? ['name' => '', 'hindi' => '', 'sort' => 10, 'active' => 1, 'image' => '', 'id' => 0];
admin_top('Categories'); ?>
<div class="cols"><section class="box"><div class="scroll"><table><tr><th>Picture</th><th>Category</th><th class="num">Products</th><th class="num">Position</th><th>Status</th><th></th></tr>
<?php foreach (rows('SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id=c.id) n FROM categories c ORDER BY sort, id') as $x) echo '<tr><td>' . ($x['image'] ? '<img class="pic wide" src="' . src($x['image']) . '" alt="">' : '') . '</td><td><b>' . e($x['name']) . '</b><small lang="hi">' . e($x['hindi']) . '</small></td><td class="num">' . $x['n'] . '</td><td class="num">' . $x['sort'] . '</td><td><span class="pill ' . ($x['active'] ? 'on">Visible' : '">Hidden') . '</span></td><td class="acts"><a href="?id=' . $x['id'] . '#form">Edit</a>' . del_btn('delete', $x['id'], $x['name']) . '</td></tr>'; ?></table></div></section>
<form method="post" enctype="multipart/form-data" class="box stack" id="form"><?= csrf() ?><input type="hidden" name="do" value="save"><h2><?= $c['id'] ? 'Edit category' : 'Add category' ?></h2>
<label>Name<input name="name" maxlength="100" value="<?= e($c['name']) ?>" required></label><label>Hindi name<input name="hindi" lang="hi" maxlength="100" value="<?= e($c['hindi']) ?>"></label>
<label>Picture<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>A wide picture works best</small></label><label>Position<input type="number" name="sort" value="<?= $c['sort'] ?>"></label>
<label class="check"><input type="checkbox" name="active" <?= $c['active'] ? 'checked' : '' ?>> Show in shop</label><button class="btn">Save category</button><?php if ($c['id']) echo '<a href="categories.php">Cancel</a>'; ?></form></div>
<?php admin_end();
