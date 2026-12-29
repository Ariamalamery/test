<?php
require __DIR__ . '/../auth.php';
header('Content-Type: application/json; charset=utf-8');

try {
    ensure_users_schema($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $productKey = trim((string)($_GET['product_key'] ?? ''));
        if ($productKey === '') {
            echo json_encode(['average' => 0, 'count' => 0, 'reviews' => []]);
            exit;
        }

        $stmt = $pdo->prepare('SELECT reviewer_name, rating, comment, created_at FROM reviews WHERE product_key = ? ORDER BY id DESC LIMIT 20');
        $stmt->execute([$productKey]);
        $rows = $stmt->fetchAll();

        $count = count($rows);
        $avg = $count > 0 ? round(array_sum(array_column($rows, 'rating')) / $count, 1) : 0;

        echo json_encode([
            'average' => $avg,
            'count' => $count,
            'reviews' => $rows,
        ]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $user = current_user();
        if ($user === null) {
            http_response_code(401);
            echo json_encode(['error' => 'Please sign in to submit a review.']);
            exit;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $productKey = trim((string)($data['product_key'] ?? ''));
        $rating = (int)($data['rating'] ?? 0);
        $comment = trim((string)($data['comment'] ?? ''));

        if ($productKey === '' || $rating < 1 || $rating > 5 || $comment === '') {
            http_response_code(422);
            echo json_encode(['error' => 'Please select a rating (1-5) and write a comment.']);
            exit;
        }

        $insert = $pdo->prepare('INSERT INTO reviews (product_key, user_id, reviewer_name, rating, comment) VALUES (?, ?, ?, ?, ?)');
        $insert->execute([mb_substr($productKey, 0, 120), (int)$user['id'], $user['full_name'], $rating, $comment]);

        $stmt = $pdo->prepare('SELECT reviewer_name, rating, comment, created_at FROM reviews WHERE product_key = ? ORDER BY id DESC LIMIT 20');
        $stmt->execute([$productKey]);
        $rows = $stmt->fetchAll();
        $count = count($rows);
        $avg = $count > 0 ? round(array_sum(array_column($rows, 'rating')) / $count, 1) : 0;

        echo json_encode([
            'success' => true,
            'average' => $avg,
            'count' => $count,
            'reviews' => $rows,
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not load reviews right now.']);
}
?>
