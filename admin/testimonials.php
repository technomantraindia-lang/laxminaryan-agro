<?php
require '_init.php';
$id = (int)($_GET['id'] ?? 0);
if (post('do') === 'delete' && ($t = row('SELECT * FROM testimonials WHERE id=?', [(int)post('id')]))) { q('DELETE FROM testimonials WHERE id=?', [$t['id']]); drop_picture($t['photo']); flash('Testimonial deleted.'); go('testimonials.php'); }
if (post('do') === 'toggle') { q('UPDATE testimonials SET active = 1 - active WHERE id=?', [(int)post('id')]); flash('Testimonial updated.'); go('testimonials.php'); }
if (post('do') === 'save') {
    $old = $id ? row('SELECT * FROM testimonials WHERE id=?', [$id]) : null; $pic = save_picture($_FILES['photo'] ?? null);
    if (post('name') === '' || post('message') === '') { if ($pic) drop_picture($pic); flash('Enter a name and the review.', 'bad'); go('testimonials.php'); }
    if ($pic === null) flash('The photo ' . BAD_PICTURE, 'bad');
    $d = [post('name', 100), post('city', 100), min(5, max(1, (int)post('rating'))), post('message', 1000), $pic ?: ($old['photo'] ?? ''), (int)post('sort'), (int)isset($_POST['active'])];
    if ($old) { q('UPDATE testimonials SET name=?, city=?, rating=?, message=?, photo=?, sort=?, active=? WHERE id=?', [...$d, $id]); if ($pic) drop_picture($old['photo']); }
    else q('INSERT INTO testimonials (name, city, rating, message, photo, sort, active) VALUES (?,?,?,?,?,?,?)', $d);
    flash('Testimonial saved.'); go('testimonials.php');
}
$t = ($id ? row('SELECT * FROM testimonials WHERE id=?', [$id]) : null) ?? ['id' => 0, 'name' => '', 'city' => '', 'rating' => 5, 'message' => '', 'sort' => 0, 'active' => 1];
admin_top('Testimonials'); ?>
<p class="mute">The first 6 approved reviews show on the home page. Reviews sent by customers wait here until you approve them.</p>
<div class="cols"><section class="box"><?php $list = rows('SELECT * FROM testimonials ORDER BY active, sort, id DESC'); if (!$list) echo '<p class="empty">No testimonials yet.</p>'; else { ?><div class="scroll"><table><tr><th>Customer</th><th>Review</th><th>Status</th><th></th></tr>
<?php foreach ($list as $x) echo '<tr><td><b>' . e($x['name']) . '</b><small>' . e($x['city']) . ($x['customer_id'] ? ' (sent from shop)' : '') . '</small></td><td class="long">' . $x['rating'] . ' stars<br>' . e($x['message']) . '</td><td><form method="post">' . csrf() . '<input type="hidden" name="id" value="' . $x['id'] . '"><button class="pill ' . ($x['active'] ? 'on' : '') . '" name="do" value="toggle">' . ($x['active'] ? 'Visible' : 'Approve') . '</button></form></td><td class="acts"><a href="?id=' . $x['id'] . '#form">Edit</a>' . del_btn('delete', $x['id'], 'this testimonial') . '</td></tr>'; ?></table></div><?php } ?></section>
<form method="post" enctype="multipart/form-data" class="box stack" id="form"><?= csrf() ?><input type="hidden" name="do" value="save"><h2><?= $t['id'] ? 'Edit testimonial' : 'Add testimonial' ?></h2>
<label>Customer name<input name="name" maxlength="100" value="<?= e($t['name']) ?>" required></label><div class="two"><label>City<input name="city" maxlength="100" value="<?= e($t['city']) ?>"></label><label>Stars<select name="rating"><?= opt([5 => 5, 4 => 4, 3 => 3, 2 => 2, 1 => 1], $t['rating']) ?></select></label></div>
<label>Review<textarea name="message" rows="5" maxlength="1000" required><?= e($t['message']) ?></textarea></label><label>Photo (optional)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><label>Position<input type="number" name="sort" value="<?= $t['sort'] ?>"></label>
<label class="check"><input type="checkbox" name="active" <?= $t['active'] ? 'checked' : '' ?>> Show on home page</label><button class="btn">Save testimonial</button><?php if ($t['id']) echo '<a href="testimonials.php">Cancel</a>'; ?></form></div>
<?php admin_end();
