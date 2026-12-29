<?php
require __DIR__ . '/auth.php';
ensure_users_schema($pdo);

$redirect = trim($_GET['redirect'] ?? 'PRO.php');
if ($redirect === '' || strpos($redirect, '://') !== false || $redirect[0] === '/') {
    $redirect = 'PRO.php';
}

if (current_user() !== null) {
    header('Location: ' . $redirect);
    exit;
}

$error = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = mb_strtolower(trim($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($emailValue === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, full_name, email, phone, address, password_hash FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$emailValue]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid email or password.';
        } else {
            login_user($user);
            header('Location: ' . $redirect);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign In | NUIT LUNE</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>
<body>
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
    <section class="auth-page">
      <div class="auth-card">
        <p class="auth-eyebrow">CLIENT ACCOUNT</p>
        <h2>Sign In</h2>
        <p class="auth-subtitle">Sign in to add pieces to your bag and complete your order.</p>

        <?php if ($error !== ''): ?>
          <p class="auth-error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>

        <form method="post" class="contact-form auth-form">
          <label for="email">Email</label>
          <input id="email" name="email" type="email" value="<?= e($emailValue) ?>" required maxlength="190" />

          <label for="password">Password</label>
          <input id="password" name="password" type="password" required minlength="6" />

          <button type="submit">Sign In</button>
        </form>

        <p class="auth-switch">
          New to NUIT LUNE?
          <a href="register.php?redirect=<?= urlencode($redirect) ?>">Create an account</a>
        </p>
      </div>
    </section>
  </main>

  <footer>
    <div>
      <p>© 2025 NUIT LUNE - All rights reserved.</p>
    </div>
  </footer>
  <script src="js/cart.js"></script>
</body>
</html>
