<?php
require 'inc/init.php';
$page = 'products'; $title = 'All Products';
if (is_string($_GET['cat'] ?? null)) $title = val('SELECT name FROM categories WHERE slug = ? AND active = 1', [$_GET['cat']]) ?: $title;
require 'inc/header.php'; ?>
<div class="shop-page">
<div class="shop-head"><div class="wrap">
  <div><div class="crumb"><a href="index.php">Home</a> / Products</div><h1 id="title"><?= e($title) ?></h1><p>Dals, pulses, spices and flours, from 500 g packs to 50 kg sacks.</p></div>
  <img src="images/store/banner-pulses.webp" width="1240" height="780" alt="">
</div></div>
<nav class="wrap chips" aria-label="Categories">
  <a href="products.php"<?= $catNow ? '' : ' aria-current="page"' ?>><i class="all"></i>All</a>
  <?php foreach ($store['cats'] as $c): ?><a href="products.php?cat=<?= e($c['slug']) ?>"<?= $catNow === $c['slug'] ? ' aria-current="page"' : '' ?>><?php if ($c['image']): ?><img src="<?= e($c['image']) ?>" alt=""><?php else: ?><i></i><?php endif ?><?= e($c['name']) ?></a><?php endforeach ?>
</nav>
<div class="wrap shop">
  <aside class="side"><details id="filter-box" open><summary>Filters</summary><form id="filters">
    <fieldset id="f-cat"><legend>Category</legend></fieldset>
    <fieldset id="f-size"><legend>Pack size</legend></fieldset>
  </form></details></aside>
  <div>
    <div class="bar"><span id="count" role="status"></span><label><span class="sr">Sort by</span><select id="sort"><option value="">Sort: Default</option><option value="low">Price: low to high</option><option value="high">Price: high to low</option><option value="name">Name: A to Z</option></select></label></div>
    <div class="grid" id="list"></div>
    <div class="empty" id="none" hidden><b>No products match</b><p>Try another spelling, or clear the search and filters.</p><a class="btn" href="products.php">Show all products</a></div>
  </div>
</div>
</div>
<?php require 'inc/footer.php';
