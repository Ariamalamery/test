<?php
require __DIR__ . '/auth.php';

// Ensure curated gift sets exist once per session
if (empty($_SESSION['nl_gifts_seeded'])) {
    $giftCatId = $pdo->query("SELECT id FROM categories WHERE slug = 'gifts' LIMIT 1")->fetchColumn();
    if ($giftCatId) {
        $curatedGifts = [
            ['Pearl & Gold Gift Box', 'Luminous pearl drop earrings presented in our ivory ribbon box.', 165.00, 'DIOR/dior10.jpeg'],
            ['Crystal Pendant Coffret', 'A sparkling crystal pendant necklace ready for unforgettable moments.', 189.00, 'DIOR/dior1.jpeg'],
            ['Maison Signature Trio', 'Classic pearl button earrings curated for timeless elegance.', 175.00, 'CHANEL/chanal1 (1).jpeg'],
            ['Golden Evening Set', 'A refined luxury gift edition crafted for celebrations and anniversaries.', 220.00, 'CARTIER/cartier1.jpeg'],
        ];
        $checkStmt = $pdo->prepare('SELECT id FROM products WHERE category_id = ? AND name = ? LIMIT 1');
        $insertStmt = $pdo->prepare('INSERT INTO products (category_id, name, description, price, image, stock) VALUES (?, ?, ?, ?, ?, 20)');
        foreach ($curatedGifts as $g) {
            $checkStmt->execute([$giftCatId, $g[0]]);
            if (!$checkStmt->fetchColumn()) {
                $insertStmt->execute([$giftCatId, $g[0], $g[1], $g[2], $g[3]]);
            }
        }
    }
    $_SESSION['nl_gifts_seeded'] = true;
}
session_write_close();

$stmt = $pdo->query("SELECT p.id, p.name, p.description, p.price, p.image, p.stock FROM products p JOIN categories c ON c.id = p.category_id WHERE p.is_active = 1 AND c.slug = 'gifts' ORDER BY p.id");
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Gifts | NUIT LUNE</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>
<body class="gifts-page">
  <header>
    <h1>NUIT LUNE</h1>
    <nav>
      <ul>
        <li><a href="index.html">Home</a></li>
        <li><a href="PRO.php">Products</a></li>
        <li><a class="active" href="GIFT.php">Gifts</a></li>
        <li><a href="About Us.html">About Us</a></li>
        <li><a href="Contact Us.html">Contact</a></li>
        <li><a href="cart.php">Cart (<span class="cart-count">0</span>)</a></li>
      </ul>
    </nav>
  </header>

  <main>
    <section class="gift-hero">
      <p class="gift-eyebrow">THE ART OF GIFTING</p>
      <h2 class="hero-title">Curated Gift Sets</h2>
      <p class="gift-lead">Thoughtfully paired jewelry coffrets wrapped in our signature ivory box with satin ribbon and a complimentary note.</p>
    </section>

    <section class="gift-catalog" aria-label="Curated gifts">
      <div class="gifts-container gifts-grid-3">
        <?php foreach ($products as $product): ?>
          <div class="grid-item gift-card">
            <div class="gift-media">
              <span class="gift-badge">Gift Edition</span>
              <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>" loading="lazy" decoding="async" />
            </div>
            <h3><?= e($product['name']) ?></h3>
            <?php if (!empty($product['description'])): ?>
              <p class="gift-desc"><?= e($product['description']) ?></p>
            <?php endif; ?>
            <p class="gift-price">$<?= number_format((float)$product['price'], 2) ?></p>
            <button
              type="button"
              class="add-to-cart"
              data-id="<?= (int)$product['id'] ?>"
              data-name="<?= e($product['name']) ?>"
              data-description="<?= e($product['description'] ?? '') ?>"
              data-price="<?= e($product['price']) ?>"
              data-image="<?= e($product['image']) ?>"
              data-stock="<?= (int)$product['stock'] ?>"
            >Add to Cart</button>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </main>

  <footer>
    <div>
      <p>© 2025 NUIT LUNE - All rights reserved.</p>
      <div>
        <a href="#">Instagram</a> | <a href="#">Facebook</a> | <a href="#">TikTok</a>
      </div>
    </div>
  </footer>

  <script src="js/cart.js"></script>
</body>
</html>
