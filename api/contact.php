<?php
require __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed.']);
        exit;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS contact_messages (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(150) NOT NULL,
            email VARCHAR(190) NOT NULL,
            message TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");

    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    $name = trim((string)($data['name'] ?? ''));
    $email = mb_strtolower(trim((string)($data['email'] ?? '')));
    $message = trim((string)($data['message'] ?? ''));

    if ($name === '' || $email === '' || $message === '') {
        http_response_code(422);
        echo json_encode(['error' => 'Please fill in your name, email, and message.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['error' => 'Please enter a valid email address.']);
        exit;
    }

    if (mb_strlen($name) > 150 || mb_strlen($email) > 190) {
        http_response_code(422);
        echo json_encode(['error' => 'Name or email is too long.']);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO contact_messages (full_name, email, message) VALUES (?, ?, ?)');
    $stmt->execute([$name, $email, $message]);

    echo json_encode(['success' => true, 'id' => (int)$pdo->lastInsertId()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not send your message right now.']);
}
?>
