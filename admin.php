<?php
require __DIR__ . '/auth.php';
ensure_users_schema($pdo);

// Ensure contact_messages exists so the Messages tab works even before the first message
$pdo->exec("
    CREATE TABLE IF NOT EXISTS contact_messages (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(150) NOT NULL,
        email VARCHAR(190) NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB
");

// Admin demo credentials (change before deploying publicly)
const ADMIN_USER = 'admin';
const ADMIN_PASS = 'nuitlune2025';

if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['admin_csrf'];

$loginError = '';
$flash = '';

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['is_admin']);
    header('Location: admin.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'admin_login') {
    $u = trim($_POST['username'] ?? '');
    $p = (string)($_POST['password'] ?? '');
    if ($u === ADMIN_USER && hash_equals(ADMIN_PASS, $p)) {
        session_regenerate_id(true);
        $_SESSION['is_admin'] = true;
        header('Location: admin.php');
        exit;
    }
    $loginError = 'Invalid admin username or password.';
}

$isAdmin = !empty($_SESSION['is_admin']);

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'update_order_status') {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $status = $_POST['status'] ?? 'new';
        $allowed = ['new', 'processing', 'shipped', 'completed', 'cancelled'];
        if ($orderId > 0 && in_array($status, $allowed, true)) {
            $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $stmt->execute([$status, $orderId]);
            $flash = "Order #{$orderId} status updated to {$status}.";
        }
    } elseif ($formType === 'add_product') {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $stock = max(0, (int)($_POST['stock'] ?? 20));
        $image = trim($_POST['image'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($categoryId > 0 && $name !== '' && $price > 0 && $image !== '') {
            $stmt = $pdo->prepare('INSERT INTO products (category_id, name, description, price, image, stock) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$categoryId, $name, $description, $price, $image, $stock]);
            $flash = "Product \"{$name}\" added successfully.";
        } else {
            $flash = 'Please fill in category, name, positive price, and image path.';
        }
    } elseif ($formType === 'update_product') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $stock = max(0, (int)($_POST['stock'] ?? 0));
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        if ($productId > 0 && $price > 0) {
            $stmt = $pdo->prepare('UPDATE products SET price = ?, stock = ?, is_active = ? WHERE id = ?');
            $stmt->execute([$price, $stock, $isActive, $productId]);
            $flash = "Product #{$productId} updated.";
        }
    } elseif ($formType === 'add_coupon') {
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        $percent = (int)($_POST['discount_percent'] ?? 0);
        $minOrder = max(0, (float)($_POST['min_order_amount'] ?? 0));
        if ($code !== '' && $percent >= 1 && $percent <= 90) {
            $stmt = $pdo->prepare('INSERT INTO coupons (code, discount_percent, min_order_amount, is_active) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE discount_percent = VALUES(discount_percent), min_order_amount = VALUES(min_order_amount), is_active = 1');
            $stmt->execute([$code, $percent, $minOrder]);
            $flash = "Coupon \"{$code}\" ({$percent}% off, min \$" . number_format($minOrder, 2) . ") saved.";
        } else {
            $flash = 'Enter a coupon code and discount between 1% and 90%.';
        }
    } elseif ($formType === 'toggle_coupon') {
        $couponId = (int)($_POST['coupon_id'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        if ($couponId > 0) {
            $stmt = $pdo->prepare('UPDATE coupons SET is_active = ? WHERE id = ?');
            $stmt->execute([$isActive, $couponId]);
            $flash = "Coupon #{$couponId} updated.";
        }
    }
}

$stats = ['orders' => 0, 'revenue' => 0.0, 'products' => 0, 'messages' => 0];
$orders = [];
$orderItemsMap = [];
$products = [];
$categories = [];
$messages = [];
$couponsList = [];

if ($isAdmin) {
    $stats['orders'] = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $stats['revenue'] = (float)$pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
    $stats['products'] = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();
    $stats['messages'] = (int)$pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();

    $orders = $pdo->query("
        SELECT o.id, o.total, o.payment_method, o.payment_status, o.payment_reference, o.status, o.created_at,
               c.full_name, c.phone, c.address
        FROM orders o
        JOIN customers c ON c.id = o.customer_id
        ORDER BY o.id DESC
    ")->fetchAll();

    $itemsRows = $pdo->query("
        SELECT oi.order_id, oi.quantity, oi.unit_price, p.name
        FROM order_items oi
        JOIN products p ON p.id = oi.product_id
    ")->fetchAll();
    foreach ($itemsRows as $row) {
        $orderItemsMap[(int)$row['order_id']][] = $row;
    }

    $categories = $pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();
    $products = $pdo->query("
        SELECT p.id, p.name, p.price, p.stock, p.image, p.is_active, c.name AS category_name
        FROM products p
        JOIN categories c ON c.id = p.category_id
        ORDER BY p.id DESC
    ")->fetchAll();

    $messages = $pdo->query('SELECT id, full_name, email, message, created_at FROM contact_messages ORDER BY id DESC')->fetchAll();
    $couponsList = $pdo->query('SELECT id, code, discount_percent, min_order_amount, is_active, created_at FROM coupons ORDER BY id DESC')->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard | NUIT LUNE</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>
<body class="admin-page">
  <header>
    <h1><a href="index.html" title="Return to Home">NUIT LUNE</a></h1>
    <nav>
      <ul>
        <li><a class="active" href="admin.php">Dashboard</a></li>
        <?php if ($isAdmin): ?>
          <li><a href="admin_add_product.php">Add Product</a></li>
          <li><a href="admin.php?action=logout">Logout Admin</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <main>
    <?php if (!$isAdmin): ?>
      <section class="auth-page">
        <div class="auth-card">
          <p class="auth-eyebrow">STORE MANAGEMENT</p>
          <h2>Admin Sign In</h2>
          <p class="auth-subtitle">Sign in to manage orders, products, and client messages.</p>

          <?php if ($loginError !== ''): ?>
            <p class="auth-error" role="alert"><?= e($loginError) ?></p>
          <?php endif; ?>

          <form method="post" class="contact-form auth-form">
            <input type="hidden" name="form_type" value="admin_login" />
            <label for="admin-user">Username</label>
            <input id="admin-user" name="username" required />

            <label for="admin-pass">Password</label>
            <input id="admin-pass" name="password" type="password" required />

            <button type="submit">Enter Dashboard</button>
          </form>
        </div>
      </section>
    <?php else: ?>
      <section class="admin-shell">
        <div class="admin-head">
          <div>
            <p class="auth-eyebrow">NUIT LUNE MANAGEMENT</p>
            <h2>Admin Dashboard</h2>
          </div>
          <?php if ($flash !== ''): ?>
            <p class="admin-flash" role="status"><?= e($flash) ?></p>
          <?php endif; ?>
        </div>

        <div class="admin-stats">
          <div class="admin-stat-card">
            <span>Total Orders</span>
            <strong><?= $stats['orders'] ?></strong>
          </div>
          <div class="admin-stat-card">
            <span>Total Revenue</span>
            <strong>$<?= number_format($stats['revenue'], 2) ?></strong>
          </div>
          <div class="admin-stat-card">
            <span>Active Products</span>
            <strong><?= $stats['products'] ?></strong>
          </div>
          <div class="admin-stat-card">
            <span>Client Messages</span>
            <strong><?= $stats['messages'] ?></strong>
          </div>
        </div>

        <section class="admin-panel">
          <h3>Orders</h3>
          <?php if (!$orders): ?>
            <p class="admin-empty">No orders placed yet.</p>
          <?php else: ?>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($orders as $order): ?>
                    <?php $items = $orderItemsMap[(int)$order['id']] ?? []; ?>
                    <tr>
                      <td>
                        <strong>#<?= (int)$order['id'] ?></strong>
                        <small><?= e($order['created_at']) ?></small>
                      </td>
                      <td>
                        <strong><?= e($order['full_name']) ?></strong>
                        <small><?= e($order['phone']) ?></small>
                        <small><?= e($order['address']) ?></small>
                      </td>
                      <td>
                        <?php foreach ($items as $it): ?>
                          <div><?= e($it['name']) ?> &times; <?= (int)$it['quantity'] ?> ($<?= number_format((float)$it['unit_price'], 2) ?>)</div>
                        <?php endforeach; ?>
                      </td>
                      <td><strong>$<?= number_format((float)$order['total'], 2) ?></strong></td>
                      <td>
                        <div><?= e(strtoupper(str_replace('_', ' ', $order['payment_method']))) ?></div>
                        <small><?= e($order['payment_status']) ?><?= $order['payment_reference'] ? ' · ' . e($order['payment_reference']) : '' ?></small>
                      </td>
                      <td>
                        <form method="post" class="admin-inline-form">
                          <input type="hidden" name="csrf" value="<?= e($csrf) ?>" />
                          <input type="hidden" name="form_type" value="update_order_status" />
                          <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>" />
                          <select name="status">
                            <?php foreach (['new', 'processing', 'shipped', 'completed', 'cancelled'] as $st): ?>
                              <option value="<?= $st ?>" <?= $order['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                            <?php endforeach; ?>
                          </select>
                          <button type="submit">Save</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>

        <section class="admin-panel">
          <div class="admin-panel-head">
            <h3>Products Inventory</h3>
            <a class="shop-now-btn" href="admin_add_product.php">+ Add New Product</a>
          </div>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Product</th>
                  <th>Category</th>
                  <th>Price / Stock / Active</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($products as $prod): ?>
                  <tr>
                    <td>#<?= (int)$prod['id'] ?></td>
                    <td class="admin-prod-cell">
                      <img src="<?= e($prod['image']) ?>" alt="" />
                      <strong><?= e($prod['name']) ?></strong>
                    </td>
                    <td><?= e($prod['category_name']) ?></td>
                    <td>
                      <form method="post" class="admin-inline-form">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>" />
                        <input type="hidden" name="form_type" value="update_product" />
                        <input type="hidden" name="product_id" value="<?= (int)$prod['id'] ?>" />
                        <input name="price" type="number" step="0.01" min="1" value="<?= e($prod['price']) ?>" style="width:90px" />
                        <input name="stock" type="number" min="0" value="<?= (int)$prod['stock'] ?>" style="width:70px" />
                        <label class="admin-check">
                          <input type="checkbox" name="is_active" <?= $prod['is_active'] ? 'checked' : '' ?> /> Active
                        </label>
                        <button type="submit">Update</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="admin-panel">
          <h3>Coupons Management</h3>
          <form method="post" class="admin-inline-form" style="margin-bottom: 18px;">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>" />
            <input type="hidden" name="form_type" value="add_coupon" />
            <input name="code" required maxlength="40" placeholder="Code e.g. EID25" style="text-transform:uppercase" />
            <input name="discount_percent" type="number" min="1" max="90" required placeholder="Discount %" style="width:120px" />
            <input name="min_order_amount" type="number" step="0.01" min="0" value="0" placeholder="Min Order $" style="width:130px" />
            <button type="submit">Add Coupon</button>
          </form>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Code</th>
                  <th>Discount</th>
                  <th>Min Order</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($couponsList as $cp): ?>
                  <tr>
                    <td><strong><?= e($cp['code']) ?></strong></td>
                    <td><?= (int)$cp['discount_percent'] ?>%</td>
                    <td>$<?= number_format((float)$cp['min_order_amount'], 2) ?></td>
                    <td>
                      <form method="post" class="admin-inline-form">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>" />
                        <input type="hidden" name="form_type" value="toggle_coupon" />
                        <input type="hidden" name="coupon_id" value="<?= (int)$cp['id'] ?>" />
                        <label class="admin-check">
                          <input type="checkbox" name="is_active" <?= $cp['is_active'] ? 'checked' : '' ?> /> Active
                        </label>
                        <button type="submit">Save</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="admin-panel">
          <h3>Contact Messages</h3>
          <?php if (!$messages): ?>
            <p class="admin-empty">No messages received yet.</p>
          <?php else: ?>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>From</th>
                    <th>Email</th>
                    <th>Message</th>
                    <th>Date</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($messages as $msg): ?>
                    <tr>
                      <td><strong><?= e($msg['full_name']) ?></strong></td>
                      <td><?= e($msg['email']) ?></td>
                      <td><?= e($msg['message']) ?></td>
                      <td><small><?= e($msg['created_at']) ?></small></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </section>
    <?php endif; ?>
  </main>

  <footer>
    <div>
      <p>© 2025 NUIT LUNE - All rights reserved.</p>
    </div>
  </footer>
  <script src="js/cart.js"></script>
</body>
</html>
