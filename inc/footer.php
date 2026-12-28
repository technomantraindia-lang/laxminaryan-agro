</main>
<footer class="foot"><div class="wrap">
  <div><img src="images/store/logo.png" width="520" height="246" alt="Kamal"><p><?= e(setting('company')) ?><br><?= nl2br(e(setting('address'))) ?></p><?= social_links() ?></div>
  <div><h2>Shop</h2><?php foreach ($store['cats'] as $c) echo '<a href="products.php?cat=' . e($c['slug']) . '">' . e($c['name']) . '</a>'; ?></div>
  <div><h2>Help</h2><a href="account.php">My account</a><a href="account.php#orders">My orders</a><a href="contact.php#enquiry">Bulk enquiry</a><a href="contact.php">Contact Us</a></div>
  <div><h2>Better Product, Better Taste</h2><p>Dals, pulses, spices and flours, packed under the Kamal name.</p></div>
</div><div class="copy"><p>© <?= date('Y') . ' ' . e(setting('company')) ?></p></div></footer>
<dialog class="cart" aria-labelledby="cart-title"><div class="in"><header><h2 id="cart-title">Your cart</h2><button class="x" id="close-cart">Close</button></header><div id="cart-body"></div></div></dialog>
<div class="toast" role="status"></div>
<script>const STORE = <?= json_encode($store, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;<?php if (!empty($_SESSION['clear_cart'])) { unset($_SESSION['clear_cart']); echo 'try{localStorage.removeItem("kamal-cart2")}catch(e){}'; } ?></script>
<script src="js/main.js?v=<?= filemtime(ROOT . '/js/main.js') ?>"></script>
</body>
</html>
