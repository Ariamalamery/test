<?php
require __DIR__ . '/../auth.php';
header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed.']);
        exit;
    }

    ensure_users_schema($pdo);

    $data = json_decode(file_get_contents('php://input'), true);
    $code = strtoupper(trim((string)($data['code'] ?? '')));
    $subtotal = (float)($data['subtotal'] ?? 0);

    if ($code === '') {
        http_response_code(422);
        echo json_encode(['error' => 'Please enter a coupon code.']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT code, discount_percent, min_order_amount FROM coupons WHERE code = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        http_response_code(404);
        echo json_encode(['error' => 'Invalid or inactive coupon code.']);
        exit;
    }

    $minOrder = (float)$coupon['min_order_amount'];
    if ($minOrder > 0 && $subtotal < $minOrder) {
        http_response_code(422);
        echo json_encode([
            'error' => 'This coupon requires a minimum order of $' . number_format($minOrder, 2) . '.'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'code' => $coupon['code'],
        'discount_percent' => (int)$coupon['discount_percent'],
        'min_order_amount' => $minOrder,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not verify coupon right now.']);
}
?>
