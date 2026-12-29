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
$fullName = '';
$email = '';
$phone = '';
$address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = mb_strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($fullName === '' || $email === '' || $phone === '' || $address === '' || $password === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $exists = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            $error = 'An account with this email already exists. Please sign in.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare('INSERT INTO users (full_name, email, phone, address, password_hash) VALUES (?, ?, ?, ?, ?)');
            $insert->execute([$fullName, $email, $phone, $address, $hash]);

            login_user([
                'id' => (int)$pdo->lastInsertId(),
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'address' => $address,
            ]);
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
  <title>Create Account | NUIT LUNE</title>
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
        <p class="auth-eyebrow">CLIENT REGISTRATION</p>
        <h2>Create Account</h2>
        <p class="auth-subtitle">Register your details once to shop and save pieces to your cart.</p>

        <?php if ($error !== ''): ?>
          <p class="auth-error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>

        <form method="post" class="contact-form auth-form">
          <label for="full_name">Full Name</label>
          <input id="full_name" name="full_name" value="<?= e($fullName) ?>" required maxlength="150" />

          <label for="email">Email</label>
          <input id="email" name="email" type="email" value="<?= e($email) ?>" required maxlength="190" />

          <label for="phone">Phone</label>
          <input id="phone" name="phone" value="<?= e($phone) ?>" required maxlength="30" />

          <label for="address">Address</label>
          <textarea id="address" name="address" required><?= e($address) ?></textarea>

          <label for="password">Password</label>
          <input id="password" name="password" type="password" required minlength="6" />

          <button type="submit">Register &amp; Continue</button>
        </form>

        <p class="auth-switch">
          Already registered?
          <a href="login.php?redirect=<?= urlencode($redirect) ?>">Sign in</a>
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
