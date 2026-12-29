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
    if (!is_array($data)) {
        $data = $_POST;
    }

    $email = mb_strtolower(trim($data['email'] ?? ''));
    $password = (string)($data['password'] ?? '');

    if ($email === '' || $password === '') {
        http_response_code(422);
        echo json_encode(['error' => 'Email and password are required.']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id, full_name, email, phone, address, password_hash FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid email or password.']);
        exit;
    }

    login_user($user);
    echo json_encode(['success' => true, 'user' => current_user()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not sign in right now.']);
}
?>
