<?php
require __DIR__ . '/../auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$user = current_user();
session_write_close();

echo json_encode([
    'authenticated' => $user !== null,
    'user' => $user,
]);
?>
