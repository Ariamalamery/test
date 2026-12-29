<?php
require __DIR__ . '/auth.php';
ensure_users_schema($pdo);

$user = current_user();
$flash = '';
$error = '';

if ($user !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? 'update_profile';

    if ($formType === 'update_profile') {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));

        if ($fullName === '' || $phone === '' || $address === '') {
            $error = 'Please fill in your name, phone, and address.';
        } elseif (mb_strlen($fullName) > 150 || mb_strlen($phone) > 30) {
            $error = 'Name or phone number is too long.';
        } else {
            $stmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?');
            $stmt->execute([$fullName, $phone, $address, (int)$user['id']]);
            login_user([
                'id' => (int)$user['id'],
                'full_name' => $fullName,
                'email' => $user['email'],
                'phone' => $phone,
                'address' => $address,
            ]);
            $user = current_user();
            $flash = 'Your profile details have been updated.';
        }
    } elseif ($formType === 'change_password') {
        $currentPass = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        if ($currentPass === '' || $newPass === '' || $confirmPass === '') {
            $error = 'Please fill in all password fields.';
        } elseif (strlen($newPass) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($newPass !== $confirmPass) {
            $error = 'New passwords do not match.';
        } else {
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([(int)$user['id']]);
            $hash = (string)$stmt->fetchColumn();
            if (!$hash || !password_verify($currentPass, $hash)) {
                $error = 'Current password is incorrect.';
            } else {
                $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $upd->execute([$newHash, (int)$user['id']]);
                $flash = 'Your password has been changed successfully.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Profile | NUIT LUNE</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>
<body class="profile-page">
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
    <section class="orders-shell">
      <p class="gift-eyebrow">CLIENT ACCOUNT</p>
      <h2>My Profile</h2>
      <p>Update your personal details, delivery address, or account password.</p>

      <?php if ($user === null): ?>
        <div class="orders-empty-card">
          <h3>Sign in to manage your profile</h3>
          <p>Please sign in or create an account to edit your details.</p>
          <div class="orders-empty-actions">
            <a class="shop-now-btn" href="login.php?redirect=profile.php">Sign In</a>
            <a class="shop-now-btn" href="register.php?redirect=profile.php">Create Account</a>
          </div>
        </div>
      <?php else: ?>
        <?php if ($flash !== ''): ?>
          <p class="admin-flash" role="status" style="margin-bottom: 18px;"><?= e($flash) ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
          <p class="auth-error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>

        <div class="profile-grid">
          <form method="post" class="cart-checkout-card auth-form">
            <input type="hidden" name="form_type" value="update_profile" />
            <p class="auth-eyebrow">PERSONAL DETAILS</p>
            <h3>Account Information</h3>

            <label for="profile-email">Email</label>
            <input id="profile-email" type="email" value="<?= e($user['email']) ?>" disabled />

            <label for="profile-name">Full Name</label>
            <input id="profile-name" name="full_name" value="<?= e($user['full_name']) ?>" required maxlength="150" />

            <label for="profile-phone">Phone</label>
            <input id="profile-phone" name="phone" value="<?= e($user['phone']) ?>" required maxlength="30" />

            <label for="profile-address">Delivery Address</label>
            <textarea id="profile-address" name="address" rows="3" required><?= e($user['address']) ?></textarea>

            <button type="submit">Save Changes</button>
          </form>

          <form method="post" class="cart-checkout-card auth-form">
            <input type="hidden" name="form_type" value="change_password" />
            <p class="auth-eyebrow">SECURITY</p>
            <h3>Change Password</h3>

            <label for="current-password">Current Password</label>
            <input id="current-password" name="current_password" type="password" required minlength="6" />

            <label for="new-password">New Password</label>
            <input id="new-password" name="new_password" type="password" required minlength="6" />

            <label for="confirm-password">Confirm New Password</label>
            <input id="confirm-password" name="confirm_password" type="password" required minlength="6" />

            <button type="submit">Update Password</button>
          </form>
        </div>
      <?php endif; ?>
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
