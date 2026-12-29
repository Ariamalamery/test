<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Wishlist | NUIT LUNE</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>
<body class="wishlist-page">
  <header>
    <h1>NUIT LUNE</h1>
    <nav>
      <ul>
        <li><a href="index.html">Home</a></li>
        <li><a href="PRO.php">Products</a></li>
        <li><a href="GIFT.php">Gifts</a></li>
        <li><a href="About Us.html">About Us</a></li>
        <li><a href="Contact Us.html">Contact</a></li>
        <li><a href="cart.php">Cart (<span class="cart-count">0</span>)</a></li>
      </ul>
    </nav>
  </header>

  <main>
    <section class="wishlist-shell">
      <p class="gift-eyebrow">SAVED PIECES</p>
      <h2>Your Wishlist</h2>
      <p>Keep the jewelry and gift sets you love in one place and add them to your cart anytime.</p>

      <div id="wishlist-items" class="products-container"></div>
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
