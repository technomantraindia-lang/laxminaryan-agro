<?php
require 'inc/init.php';
$page = 'home'; $title = 'Dals, Pulses, Spices and Flours';
$banners = rows('SELECT * FROM banners WHERE active = 1 ORDER BY sort, id');
$reviews = rows('SELECT * FROM testimonials WHERE active = 1 ORDER BY sort, id DESC LIMIT 6');
require 'inc/header.php';
$feat = [];
foreach ($store['products'] as $p) if ($p['featured']) $feat[$p['cat']][] = $p['id'];
?>
<?php if ($banners): ?>
<section class="slider" aria-label="Offers and highlights">
  <div class="slides">
  <?php foreach ($banners as $i => $b): $tag = $i ? 'h2' : 'h1'; ?>
    <div class="slide">
      <?php if ($b['link'] && !$b['title']) echo '<a href="' . e($b['link']) . '">'; ?>
      <picture><?php if ($b['image_mobile']): ?><source media="(max-width:760px)" srcset="<?= e($b['image_mobile']) ?>"><?php endif ?><img src="<?= e($b['image']) ?>" alt="<?= e($b['title'] ?: 'Kamal products') ?>" <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?>></picture>
      <?php if ($b['link'] && !$b['title']) echo '</a>'; ?>
      <?php if ($b['title']): ?><div class="cap"><div class="wrap"><<?= $tag ?>><?= nl2br(e($b['title'])) ?></<?= $tag ?>><p><?= e($b['subtitle']) ?></p><?php if ($b['link']): ?><a class="btn" href="<?= e($b['link']) ?>"><?= e($b['button'] ?: 'Shop now') ?></a><?php endif ?></div></div><?php endif ?>
    </div>
  <?php endforeach ?>
  </div>
  <?php if (count($banners) > 1): ?><button class="arr prev" aria-label="Previous banner">‹</button><button class="arr next" aria-label="Next banner">›</button><?php endif ?>
</section>
<?php endif ?>

<div class="wrap hero">
  <div class="ban ban-main">
    <div class="txt">
      <h2>Good dal starts with a clean grain</h2>
      <p>Dals, rajma, chana and more, in packs from 500 g to 50 kg.</p>
      <a class="btn" href="products.php">Shop all products</a>
    </div>
    <img src="images/store/banner-pulses.webp" width="1240" height="780" alt="Kamal Rajma, Chana Dal and Moong packs behind heaps of grain">
  </div>
  <a class="ban ban-side ban-flour" href="products.php?cat=flour">
    <div class="txt"><h2>Besan, Maida, Suji</h2></div>
    <span class="more">Shop flours</span>
    <img src="images/store/banner-flours.webp" width="900" height="560" alt="">
  </a>
  <a class="ban ban-side ban-bulk" href="contact.php#enquiry">
    <div class="txt"><h2>Buying in bulk?</h2><p>Packs of 10, 30 and 50 kg for shops, hotels and caterers.</p></div>
    <span class="more">Ask for a rate</span>
  </a>
</div>

<section class="block wrap">
  <div class="sec-head"><h2>Shop by category</h2></div>
  <div class="cats" id="cats"></div>
</section>

<?php $n = 0; foreach ($store['cats'] as $c): if (empty($feat[$c['slug']])) continue; ?>
<section class="block wrap">
  <div class="sec-head"><h2><?= e($c['name']) ?></h2><a href="products.php?cat=<?= e($c['slug']) ?>">See all</a></div>
  <div class="grid" data-products="<?= e(implode(' ', array_slice($feat[$c['slug']], 0, 8))) ?>"></div>
</section>
<?php if (++$n === 1): ?>
<section class="bulk" id="pack-sizes"><div class="wrap">
  <div><h2>One pack for the kitchen, a sack for the store</h2><p>Choose a small pack for home or a large one for your shop, hotel or mess. Send us your list and we will reply with a rate.</p><a class="btn gold" href="contact.php#enquiry">Send a bulk enquiry</a></div>
  <table class="sizes"><caption class="sr">Pack sizes by category</caption><tbody id="size-table"></tbody></table>
</div></section>
<?php endif; endforeach ?>

<?php if ($reviews): ?>
<section class="revs" id="reviews"><div class="wrap">
  <div class="rev-side">
    <h2>What our customers say</h2>
    <p>Bought from us? Tell others how the dal turned out.</p>
    <a class="btn" href="account.php#review">Write a review</a>
    <div class="rev-arrows"><button data-slide="#review-row" data-dir="-1" aria-label="Previous reviews">‹</button><button data-slide="#review-row" data-dir="1" aria-label="More reviews">›</button></div>
  </div>
  <div class="reviews" id="review-row" tabindex="0" aria-label="Customer reviews">
  <?php foreach ($reviews as $i => $r): ?>
    <figure class="rv<?= $i % 3 ?>">
      <figcaption><?php if ($r['photo']): ?><img src="<?= e($r['photo']) ?>" alt=""><?php else: ?><span><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span><?php endif ?><div><b><?= e($r['name']) ?></b><small><?= e($r['city']) ?></small></div></figcaption>
      <blockquote><?= nl2br(e($r['message'])) ?></blockquote>
      <div class="stars" role="img" aria-label="<?= (int)$r['rating'] ?> out of 5"><?= str_repeat('★', (int)$r['rating']) ?><i><?= str_repeat('★', 5 - (int)$r['rating']) ?></i></div>
    </figure>
  <?php endforeach ?>
  </div>
</div></section>
<?php endif ?>

<div class="wrap"><section class="brand">
  <img src="images/store/dal-bowl.webp" width="808" height="660" alt="A bowl of cooked dal with coriander and red chilli" loading="lazy">
  <div><h2>See the grain <em>before you buy it</em></h2><p>Kamal is packed by Laxmi Narayan Agro Industries in Sikar. Every dal and pulse pack has a clear window, so you know what you are taking home.</p><a class="btn line" href="contact.php">Contact us</a></div>
</section></div>
<?php require 'inc/footer.php';
