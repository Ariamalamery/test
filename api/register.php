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

    $fullName = trim($data['full_name'] ?? '');
    $email = mb_strtolower(trim($data['email'] ?? ''));
    $phone = trim($data['phone'] ?? '');
    $address = trim($data['address'] ?? '');
    $password = (string)($data['password'] ?? '');

    if ($fullName === '' || $email === '' || $phone === '' || $address === '' || $password === '') {
        http_response_code(422);
        echo json_encode(['error' => 'Please fill in all required fields.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['error' => 'Please enter a valid email address.']);
        exit;
    }

    if (mb_strlen($fullName) > 150 || mb_strlen($email) > 190 || mb_strlen($phone) > 30) {
        http_response_code(422);
        echo json_encode(['error' => 'One of the fields exceeds the maximum allowed length.']);
        exit;
    }

    if (strlen($password) < 6) {
        http_response_code(422);
        echo json_encode(['error' => 'Password must be at least 6 characters.']);
        exit;
    }

    $exists = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'An account with this email already exists. Please sign in.']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO users (full_name, email, phone, address, password_hash) VALUES (?, ?, ?, ?, ?)');
    $insert->execute([$fullName, $email, $phone, $address, $hash]);

    $user = [
        'id' => (int)$pdo->lastInsertId(),
        'full_name' => $fullName,
        'email' => $email,
        'phone' => $phone,
        'address' => $address,
    ];
    login_user($user);

    echo json_encode(['success' => true, 'user' => current_user()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not complete registration.']);
}
?>
