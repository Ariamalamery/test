<?php
require __DIR__ . '/auth.php';
ensure_users_schema($pdo);

$user = current_user();
$flash = '';
$orders = [];
$orderItemsMap = [];

if (empty($_SESSION['order_csrf'])) {
    $_SESSION['order_csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['order_csrf'];

if ($user !== null && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'cancel_order') {
    if (hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        $cancelId = (int)($_POST['order_id'] ?? 0);
        if ($cancelId > 0) {
            $pdo->beginTransaction();
            try {
                $check = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ? AND status = 'new' FOR UPDATE");
                $check->execute([$cancelId, (int)$user['id']]);
                if ($check->fetch()) {
                    $itemsToRestore = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
                    $itemsToRestore->execute([$cancelId]);
                    $restoreStock = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
                    foreach ($itemsToRestore->fetchAll() as $row) {
                        $restoreStock->execute([(int)$row['quantity'], (int)$row['product_id']]);
                    }
                    $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?")->execute([$cancelId]);
                    $flash = "Order #{$cancelId} has been cancelled.";
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
            }
        }
    }
}

if ($user !== null) {
    $stmt = $pdo->prepare("
        SELECT o.id, o.total, o.payment_method, o.payment_status, o.payment_reference, o.status, o.created_at,
               c.full_name, c.phone, c.address
        FROM orders o
        JOIN customers c ON c.id = o.customer_id
        WHERE o.user_id = ?
        ORDER BY o.id DESC
    ");
    $stmt->execute([(int)$user['id']]);
    $orders = $stmt->fetchAll();

    if ($orders) {
        $orderIds = array_map(static fn($r) => (int)$r['id'], $orders);
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $itemsStmt = $pdo->prepare("
            SELECT oi.order_id, oi.quantity, oi.unit_price, p.name, p.image
            FROM order_items oi
            JOIN products p ON p.id = oi.product_id
            WHERE oi.order_id IN ($placeholders)
        ");
        $itemsStmt->execute($orderIds);
        foreach ($itemsStmt->fetchAll() as $row) {
            $orderItemsMap[(int)$row['order_id']][] = $row;
        }
    }
}

$paymentLabels = [
    'cod' => 'Cash on Delivery',
    'bank_transfer' => 'Bank Transfer',
    'card' => 'Credit / Debit Card',
];
$paymentStatusLabels = [
    'pending' => 'Pay on delivery',
    'awaiting_verification' => 'Awaiting verification',
    'paid' => 'Paid',
];
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Orders | NUIT LUNE</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>
<body class="orders-page">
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
      <h2>My Orders</h2>
      <p>Track your NUIT LUNE orders, items, and payment status.</p>
      <?php if ($flash !== ''): ?>
        <p class="admin-flash" role="status" style="margin-bottom: 18px;"><?= e($flash) ?></p>
      <?php endif; ?>

      <?php if ($user === null): ?>
        <div class="orders-empty-card">
          <h3>Sign in to view your orders</h3>
          <p>Please sign in or create an account to see your order history.</p>
          <div class="orders-empty-actions">
            <a class="shop-now-btn" href="login.php?redirect=orders.php">Sign In</a>
            <a class="shop-now-btn" href="register.php?redirect=orders.php">Create Account</a>
          </div>
        </div>
      <?php elseif (!$orders): ?>
        <div class="orders-empty-card">
          <h3>No orders yet</h3>
          <p>You have not placed any orders with your account yet.</p>
          <a class="shop-now-btn" href="PRO.php">Browse Collection</a>
        </div>
      <?php else: ?>
        <div class="orders-list">
          <?php foreach ($orders as $order): ?>
            <?php $items = $orderItemsMap[(int)$order['id']] ?? []; ?>
            <article class="order-card">
              <div class="order-card-head">
                <div>
                  <span class="order-id">Order #<?= (int)$order['id'] ?></span>
                  <small class="order-date"><?= e($order['created_at']) ?></small>
                </div>
                <span class="order-status-badge status-<?= e($order['status']) ?>">
                  <?= e(ucfirst($order['status'])) ?>
                </span>
              </div>

              <div class="order-card-items">
                <?php foreach ($items as $item): ?>
                  <div class="order-item-row">
                    <img src="<?= e($item['image']) ?>" alt="<?= e($item['name']) ?>" />
                    <div>
                      <strong><?= e($item['name']) ?></strong>
                      <small>Qty: <?= (int)$item['quantity'] ?> &times; $<?= number_format((float)$item['unit_price'], 2) ?></small>
                    </div>
                    <strong class="order-item-sub">$<?= number_format((float)$item['unit_price'] * (int)$item['quantity'], 2) ?></strong>
                  </div>
                <?php endforeach; ?>
              </div>

              <div class="order-card-foot">
                <div class="order-meta">
                  <span><strong>Delivery:</strong> <?= e($order['full_name']) ?> · <?= e($order['phone']) ?> · <?= e($order['address']) ?></span>
                  <span>
                    <strong>Payment:</strong>
                    <?= e($paymentLabels[$order['payment_method']] ?? $order['payment_method']) ?>
                    (<?= e($paymentStatusLabels[$order['payment_status']] ?? $order['payment_status']) ?>)
                    <?= $order['payment_reference'] ? ' · ' . e($order['payment_reference']) : '' ?>
                  </span>
                </div>
                <div class="order-total-box">
                  <span>Total</span>
                  <strong>$<?= number_format((float)$order['total'], 2) ?></strong>
                  <?php if ($order['status'] === 'new'): ?>
                    <form method="post" class="order-cancel-form" onsubmit="return confirm('Cancel Order #<?= (int)$order['id'] ?>?');">
                      <input type="hidden" name="csrf" value="<?= e($csrf) ?>" />
                      <input type="hidden" name="form_type" value="cancel_order" />
                      <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>" />
                      <button type="submit" class="remove-item">Cancel Order</button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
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
