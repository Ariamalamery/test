<?php
require __DIR__ . '/db.php';
$stmt = $pdo->query("SELECT p.id, p.name, p.description, p.price, p.image, p.stock, c.name AS category FROM products p JOIN categories c ON c.id = p.category_id WHERE p.is_active = 1 AND c.slug = 'jewelry' ORDER BY p.id");
$products = $stmt->fetchAll();
?>
<!DOCTYPE html><html lang="en" dir="ltr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Products | NUIT LUNE</title><link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="style.css"></head><body>
<header><h1>NUIT LUNE</h1><nav><ul><li><a href="index.html">Home</a></li><li><a class="active" href="PRO.php">Products</a></li><li><a href="GIFT.php">Gifts</a></li><li><a href="About Us.html">About Us</a></li><li><a href="Contact Us.html">Contact</a></li><li><a href="cart.php">Cart (<span class="cart-count">0</span>)</a></li></ul></nav></header>
<main><section><h2 class="hero-title">Our Exclusive Collection</h2><p>Discover our elegant and timeless jewelry pieces inspired by Swarovski's brilliance.</p>
<div class="pro-toolbar">
  <input id="pro-search" type="search" placeholder="Search jewelry..." aria-label="Search jewelry" />
  <div class="pro-filter-pills" role="group" aria-label="Filter by type">
    <button type="button" class="pro-filter-btn is-active" data-filter="all">All</button>
    <button type="button" class="pro-filter-btn" data-filter="ring">Rings</button>
    <button type="button" class="pro-filter-btn" data-filter="necklace">Necklaces</button>
    <button type="button" class="pro-filter-btn" data-filter="bracelet">Bracelets</button>
    <button type="button" class="pro-filter-btn" data-filter="watch">Watches</button>
  </div>
  <select id="pro-sort" aria-label="Sort products">
    <option value="default">Sort: Featured</option>
    <option value="price-asc">Price: Low to High</option>
    <option value="price-desc">Price: High to Low</option>
  </select>
</div>
<p id="pro-empty-msg" class="pro-empty-msg" hidden>No matching pieces found.</p>
<div class="products-container">
<?php foreach ($products as $product): ?><div class="grid-item"><img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>" loading="lazy" decoding="async"><h3><?= e($product['name']) ?></h3><p>Price: $<?= number_format((float)$product['price'], 2) ?></p><button type="button" class="add-to-cart" data-id="<?= (int)$product['id'] ?>" data-name="<?= e($product['name']) ?>" data-description="<?= e($product['description'] ?? '') ?>" data-price="<?= e($product['price']) ?>" data-image="<?= e($product['image']) ?>" data-stock="<?= (int)$product['stock'] ?>">Add to Cart</button></div><?php endforeach; ?>
</div></section></main><footer><div><p>© 2025 NUIT LUNE - All rights reserved.</p><div><a href="#">Instagram</a> | <a href="#">Facebook</a> | <a href="#">TikTok</a></div></div></footer><script src="js/cart.js"></script></body></html>
