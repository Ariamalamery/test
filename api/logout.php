<?php
require __DIR__ . '/../auth.php';
header('Content-Type: application/json; charset=utf-8');

logout_user();
echo json_encode(['success' => true]);
?>
