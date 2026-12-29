<?php
require __DIR__ . '/auth.php';
logout_user();
$target = $_SERVER['HTTP_REFERER'] ?? 'index.html';
if (strpos($target, 'logout.php') !== false) {
    $target = 'index.html';
}
header('Location: ' . $target);
exit;
?>
