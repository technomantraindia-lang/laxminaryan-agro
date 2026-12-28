<?php
require '_init.php';
$id = (int)($_GET['id'] ?? 0);
if (post('do') === 'delete' && ($b = row('SELECT * FROM banners WHERE id=?', [(int)post('id')]))) { q('DELETE FROM banners WHERE id=?', [$b['id']]); drop_picture($b['image']); drop_picture($b['image_mobile']); flash('Banner deleted.'); go('banners.php'); }
if (post('do') === 'save') {
    $old = $id ? row('SELECT * FROM banners WHERE id=?', [$id]) : null; $link = post('link');
    $a = save_picture($_FILES['image'] ?? null); $m = save_picture($_FILES['image_mobile'] ?? null);
    if ($link !== '' && !preg_match('#^(https?://|[a-z-]+\.php)#i', $link)) { flash('The link must start with https:// or be a shop page such as products.php.', 'bad'); $link = $old['link'] ?? ''; }
    if ($a === null || $m === null) flash('A picture ' . BAD_PICTURE, 'bad');
    $img = $a ?: ($old['image'] ?? '');
    if ($img === '') { if ($m) drop_picture($m); flash('Choose a banner picture.', 'bad'); go('banners.php'); }
    $mob = $m ?: (isset($_POST['nomobile']) ? '' : ($old['image_mobile'] ?? ''));
    $d = [post('title', 200), post('subtitle', 300), post('button', 50), $link, $img, $mob, (int)post('sort'), (int)isset($_POST['active'])];
    if ($old) { q('UPDATE banners SET title=?, subtitle=?, button=?, link=?, image=?, image_mobile=?, sort=?, active=? WHERE id=?', [...$d, $id]); if ($old['image'] !== $img) drop_picture($old['image']); if ($old['image_mobile'] !== $mob) drop_picture($old['image_mobile']); }
    else q('INSERT INTO banners (title, subtitle, button, link, image, image_mobile, sort, active) VALUES (?,?,?,?,?,?,?,?)', $d);
    flash('Banner saved.'); go('banners.php');
}
$b = ($id ? row('SELECT * FROM banners WHERE id=?', [$id]) : null) ?? ['id' => 0, 'title' => '', 'subtitle' => '', 'button' => '', 'link' => 'products.php', 'image' => '', 'image_mobile' => '', 'sort' => 10, 'active' => 1];
admin_top('Banners'); ?>
<p class="mute">These show at the very top of the home page. With two or more, shoppers can slide between them.</p>
<div class="cols"><section class="box"><?php $list = rows('SELECT * FROM banners ORDER BY sort, id'); if (!$list) echo '<p class="empty">No banners yet.</p>'; foreach ($list as $x) echo '<div class="banner"><img src="' . src($x['image']) . '" alt=""><div><b>' . e($x['title'] ?: 'Picture only') . '</b><span class="pill ' . ($x['active'] ? 'on">Visible' : '">Hidden') . '</span><span class="acts"><a href="?id=' . $x['id'] . '#form">Edit</a>' . del_btn('delete', $x['id'], 'this banner') . '</span></div></div>'; ?></section>
<form method="post" enctype="multipart/form-data" class="box stack" id="form"><?= csrf() ?><input type="hidden" name="do" value="save"><h2><?= $b['id'] ? 'Edit banner' : 'Add banner' ?></h2>
<label>Banner picture<input type="file" name="image" accept="image/jpeg,image/png,image/webp" <?= $b['image'] ? '' : 'required' ?>><small>Best size 1920 x 760. Keep the left side clear if you add text.</small></label>
<label>Mobile picture (optional)<input type="file" name="image_mobile" accept="image/jpeg,image/png,image/webp"><small>Best size 900 x 1080</small></label><?php if ($b['image_mobile']) echo '<label class="check"><input type="checkbox" name="nomobile"> Remove the current mobile picture</label>'; ?>
<label>Heading (optional)<textarea name="title" rows="2" maxlength="200"><?= e($b['title']) ?></textarea><small>Leave empty to show only the picture</small></label><label>Text<input name="subtitle" maxlength="300" value="<?= e($b['subtitle']) ?>"></label>
<div class="two"><label>Button text<input name="button" maxlength="50" value="<?= e($b['button']) ?>"></label><label>Link<input name="link" value="<?= e($b['link']) ?>"></label></div><label>Position<input type="number" name="sort" value="<?= $b['sort'] ?>"></label>
<label class="check"><input type="checkbox" name="active" <?= $b['active'] ? 'checked' : '' ?>> Show on home page</label><button class="btn">Save banner</button><?php if ($b['id']) echo '<a href="banners.php">Cancel</a>'; ?></form></div>
<?php admin_end();
