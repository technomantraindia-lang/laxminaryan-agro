<?php
require '_init.php';
if (post('do') === 'read') { q('UPDATE enquiries SET is_read = 1 - is_read WHERE id=?', [(int)post('id')]); go('enquiries.php'); }
if (post('do') === 'delete') { q('DELETE FROM enquiries WHERE id=?', [(int)post('id')]); flash('Enquiry deleted.'); go('enquiries.php'); }
$n = (int)val('SELECT COUNT(*) FROM enquiries'); $p = max(1, (int)($_GET['p'] ?? 1));
$list = rows('SELECT * FROM enquiries ORDER BY is_read, id DESC LIMIT 25 OFFSET ' . ($p - 1) * 25);
admin_top('Enquiries'); if (!$list) echo '<section class="box"><p class="empty">No enquiries yet. Messages from the contact page show here.</p></section>';
foreach ($list as $x): ?><section class="box msg <?= $x['is_read'] ? '' : 'unread' ?>"><div class="msg-top"><div><b><?= e($x['name']) ?></b><small><?= e($x['subject'] . ($x['city'] ? ', ' . $x['city'] : '')) ?>, <?= when($x['created_at']) ?></small></div><span class="links"><a href="tel:+91<?= e($x['phone']) ?>">Call <?= e(fmt_phone($x['phone'])) ?></a><a target="_blank" rel="noopener" href="https://wa.me/91<?= e($x['phone']) ?>">WhatsApp</a></span></div><p><?= nl2br(e($x['message'])) ?></p>
<div class="acts"><form method="post" class="inline"><?= csrf() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="link" name="do" value="read"><?= $x['is_read'] ? 'Mark as unread' : 'Mark as read' ?></button></form><?= del_btn('delete', $x['id'], 'this enquiry') ?></div></section><?php endforeach;
echo pager($n, 25, $p); admin_end();
