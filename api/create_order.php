<?php
require __DIR__ . '/../auth.php';
header('Content-Type: application/json; charset=utf-8');

/**
 * Resolves a static maison product (no DB id) to a row in `products` so every
 * order item maintains referential integrity in `order_items`.
 */
function resolve_maison_product(PDO $pdo, array $item): array {
    $name = trim((string)($item['name'] ?? ''));
    $image = trim((string)($item['image'] ?? ''));
    $price = filter_var($item['price'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($name === '' || $image === '' || $price === false || $price <= 0) {
        throw new DomainException('Invalid maison product details.');
    }

    $findExisting = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE name = ? AND image = ? AND is_active = 1 FOR UPDATE');
    $findExisting->execute([$name, $image]);
    $existing = $findExisting->fetch();
    if ($existing) {
        return $existing;
    }

    $catStmt = $pdo->prepare("SELECT id FROM categories WHERE slug = 'maison' LIMIT 1");
    $catStmt->execute();
    $categoryId = $catStmt->fetchColumn();
    if (!$categoryId) {
        $pdo->prepare("INSERT INTO categories (name, slug) VALUES ('Maison', 'maison')")->execute();
        $categoryId = (int)$pdo->lastInsertId();
    }

    $insert = $pdo->prepare('INSERT INTO products (category_id, name, description, price, image, stock) VALUES (?, ?, ?, ?, ?, 20)');
    $insert->execute([$categoryId, mb_substr($name, 0, 150), 'Maison collection piece', round((float)$price, 2), mb_substr($image, 0, 255)]);
    $newId = (int)$pdo->lastInsertId();

    $findNew = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ? FOR UPDATE');
    $findNew->execute([$newId]);
    return $findNew->fetch();
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed.']);
        exit;
    }

    ensure_users_schema($pdo);
    $user = current_user();

    $data = json_decode(file_get_contents('php://input'), true);
    $customer = $data['customer'] ?? [];
    $items = $data['items'] ?? [];
    $name = trim($customer['name'] ?? ($user['full_name'] ?? ''));
    $phone = trim($customer['phone'] ?? ($user['phone'] ?? ''));
    $address = trim($customer['address'] ?? ($user['address'] ?? ''));

    $payment = $data['payment'] ?? [];
    $paymentMethod = $payment['method'] ?? 'cod';
    $allowedMethods = ['cod', 'bank_transfer', 'card'];
    if (!in_array($paymentMethod, $allowedMethods, true)) {
        http_response_code(422);
        echo json_encode(['error' => 'Please select a valid payment method.']);
        exit;
    }

    $paymentStatus = 'pending';
    $paymentReference = null;

    if ($paymentMethod === 'bank_transfer') {
        $ref = trim((string)($payment['reference'] ?? ''));
        if ($ref === '' || mb_strlen($ref) > 120) {
            http_response_code(422);
            echo json_encode(['error' => 'Please enter a valid bank transfer reference number.']);
            exit;
        }
        $paymentStatus = 'awaiting_verification';
        $paymentReference = $ref;
    } elseif ($paymentMethod === 'card') {
        $cardHolder = trim((string)($payment['card_holder'] ?? ''));
        $cardDigits = preg_replace('/\D+/', '', (string)($payment['card_number'] ?? ''));
        $cardExpiry = trim((string)($payment['card_expiry'] ?? ''));
        $cardCvv = preg_replace('/\D+/', '', (string)($payment['card_cvv'] ?? ''));
        if ($cardHolder === '' || strlen($cardDigits) < 12 || strlen($cardDigits) > 19 || $cardExpiry === '' || strlen($cardCvv) < 3) {
            http_response_code(422);
            echo json_encode(['error' => 'Please enter valid card details to complete payment.']);
            exit;
        }
        $paymentStatus = 'paid';
        $paymentReference = 'Card **** ' . substr($cardDigits, -4);
    }

    if ($name === '' || $phone === '' || $address === '' || !is_array($items) || count($items) === 0) {
        http_response_code(422);
        echo json_encode(['error' => 'Enter your details and add at least one product.']);
        exit;
    }
    if (mb_strlen($name) > 150 || mb_strlen($phone) > 30) {
        http_response_code(422);
        echo json_encode(['error' => 'Name or phone number is too long.']);
        exit;
    }

    $couponCode = strtoupper(trim((string)($data['coupon_code'] ?? '')));
    $discountRate = 0.0;
    $couponMinOrder = 0.0;
    if ($couponCode !== '') {
        $couponStmt = $pdo->prepare('SELECT code, discount_percent, min_order_amount FROM coupons WHERE code = ? AND is_active = 1 LIMIT 1');
        $couponStmt->execute([$couponCode]);
        $couponRow = $couponStmt->fetch();
        if (!$couponRow) {
            http_response_code(422);
            echo json_encode(['error' => 'Invalid or inactive promo code.']);
            exit;
        }
        $couponCode = $couponRow['code'];
        $discountRate = ((int)$couponRow['discount_percent']) / 100;
        $couponMinOrder = (float)$couponRow['min_order_amount'];
    } else {
        $couponCode = null;
    }

    $pdo->beginTransaction();
    $checked = [];
    $total = 0.0;
    $find = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ? AND is_active = 1 FOR UPDATE');

    foreach ($items as $item) {
        $rawId = $item['id'] ?? null;
        $id = is_numeric($rawId) && (int)$rawId > 0 ? (int)$rawId : null;
        $qty = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
        if (!$qty || $qty < 1) {
            throw new DomainException('Invalid item quantity.');
        }

        if ($id !== null) {
            $find->execute([$id]);
            $product = $find->fetch();
            if (!$product) {
                throw new DomainException('A product in your cart is unavailable.');
            }
        } else {
            $product = resolve_maison_product($pdo, $item);
            $id = (int)$product['id'];
        }

        if ($qty > (int)$product['stock']) {
            throw new DomainException('Not enough stock for ' . $product['name'] . '.');
        }
        if (isset($checked[$id])) {
            throw new DomainException('Duplicate cart items were submitted.');
        }
        $checked[$id] = ['product' => $product, 'quantity' => $qty];
        $total += (float)$product['price'] * $qty;
    }

    $stmt = $pdo->prepare('INSERT INTO customers (full_name, phone, address) VALUES (?, ?, ?)');
    $stmt->execute([$name, $phone, $address]);
    $customerId = (int)$pdo->lastInsertId();

    $subtotal = round($total, 2);
    if ($couponCode !== null && $couponMinOrder > 0 && $subtotal < $couponMinOrder) {
        throw new DomainException('Coupon ' . $couponCode . ' requires a minimum order of $' . number_format($couponMinOrder, 2) . '.');
    }
    $discountAmount = round($subtotal * $discountRate, 2);
    $finalTotal = max(0.0, round($subtotal - $discountAmount, 2));

    $userId = $user ? (int)$user['id'] : null;
    $stmt = $pdo->prepare("INSERT INTO orders (user_id, customer_id, total, coupon_code, discount_amount, payment_method, payment_status, payment_reference, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'new')");
    $stmt->execute([$userId, $customerId, $finalTotal, $couponCode, $discountAmount, $paymentMethod, $paymentStatus, $paymentReference]);
    $orderId = (int)$pdo->lastInsertId();

    $insertItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
    $updateStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
    foreach ($checked as $id => $row) {
        $insertItem->execute([$orderId, $id, $row['quantity'], $row['product']['price']]);
        $updateStock->execute([$row['quantity'], $id]);
    }

    $pdo->commit();
    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'subtotal' => $subtotal,
        'coupon_code' => $couponCode,
        'discount_amount' => $discountAmount,
        'total' => $finalTotal,
        'payment_method' => $paymentMethod,
        'payment_status' => $paymentStatus,
        'payment_reference' => $paymentReference,
    ]);
} catch (DomainException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'An unexpected error occurred while saving your order.']);
}
?>
