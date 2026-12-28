<?php
// Set $page and $title before including this file.
$store = store_data();
$me = customer();
$catNow = $page === 'products' && is_string($_GET['cat'] ?? null) ? $_GET['cat'] : '';
$search = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
$nav = fn($href, $label, $on) => '<a href="' . e($href) . '"' . ($on ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Kamal</title>
<meta name="description" content="<?= e($desc ?? 'Shop Kamal dals, whole pulses, spices and flours in packs from 500 g to 50 kg.') ?>">
<link rel="icon" href="images/store/logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Mukta:wght@400;600;700;800&display=swap">
<link rel="stylesheet" href="css/style.css?v=<?= filemtime(ROOT . '/css/style.css') ?>">
</head>
<body data-page="<?= e($page) ?>">
<div class="top"><div class="wrap"><span><?= e(setting('company')) ?>, Sikar</span><span>Call <a href="tel:+91<?= e(setting('phone')) ?>"><?= e(fmt_phone(setting('phone'))) ?></a></span></div></div>
<header class="head">
  <div class="wrap main">
    <a class="logo" href="index.php"><img src="images/store/logo.png" width="520" height="246" alt="Kamal home"></a>
    <form class="search" action="products.php" role="search">
      <label class="sr" for="q">Search products</label>
      <input id="q" name="q" type="search" placeholder="Search dal, rajma, jeera, besan" value="<?= e($search) ?>">
      <button>Search</button>
    </form>
    <div class="tools">
      <a class="tool" href="account.php" aria-label="<?= $me ? 'My account' : 'Login' ?>"><?= icon('user') ?><span><?= $me ? e(explode(' ', $me['name'])[0]) : 'Login' ?></span></a>
      <button class="tool solid" id="open-cart" aria-label="Open cart"><?= icon('cart') ?><span>Cart</span><b id="cart-count">0</b></button>
    </div>
  </div>
  <nav class="nav" aria-label="Main"><div class="wrap">
    <?= $nav('index.php', 'Home', $page === 'home') . $nav('products.php', 'All Products', $page === 'products' && !$catNow) ?>
    <?php foreach ($store['cats'] as $c) echo $nav('products.php?cat=' . $c['slug'], $c['name'], $catNow === $c['slug']); ?>
    <?= $nav('contact.php', 'Contact Us', $page === 'contact') ?>
  </div></nav>
</header>
<main>
<?php if ($f = show_flash()) echo '<div class="wrap flash">' . $f . '</div>'; ?>
