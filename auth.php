<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Ensures the users table and orders.user_id column exist even if database.sql
 * was imported before user accounts were added.
 */
function ensure_users_schema(PDO $pdo): void {
    static $checked = false;
    if ($checked || !empty($_SESSION['nl_schema_v6'])) {
        return;
    }
    $checked = true;

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(150) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            phone VARCHAR(30) NOT NULL,
            address TEXT NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");

    $colStmt = $pdo->query("
        SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'user_id'
    ");
    if ((int)$colStmt->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN user_id INT UNSIGNED NULL AFTER id");
        $pdo->exec("
            ALTER TABLE orders
            ADD CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id)
            ON UPDATE CASCADE ON DELETE SET NULL
        ");
    }

    $payColStmt = $pdo->query("
        SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'payment_method'
    ");
    if ((int)$payColStmt->fetchColumn() === 0) {
        $pdo->exec("
            ALTER TABLE orders
            ADD COLUMN payment_method ENUM('cod','bank_transfer','card') NOT NULL DEFAULT 'cod' AFTER total,
            ADD COLUMN payment_status ENUM('pending','awaiting_verification','paid') NOT NULL DEFAULT 'pending' AFTER payment_method,
            ADD COLUMN payment_reference VARCHAR(120) NULL AFTER payment_status
        ");
    }

    $couponColStmt = $pdo->query("
        SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'coupon_code'
    ");
    if ((int)$couponColStmt->fetchColumn() === 0) {
        $pdo->exec("
            ALTER TABLE orders
            ADD COLUMN coupon_code VARCHAR(40) NULL AFTER total,
            ADD COLUMN discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER coupon_code
        ");
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS coupons (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(40) NOT NULL UNIQUE,
            discount_percent TINYINT UNSIGNED NOT NULL,
            min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");

    $minColStmt = $pdo->query("
        SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'coupons' AND COLUMN_NAME = 'min_order_amount'
    ");
    if ((int)$minColStmt->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE coupons ADD COLUMN min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER discount_percent");
        $pdo->exec("UPDATE coupons SET min_order_amount = 150.00 WHERE code = 'GIFT15' AND min_order_amount = 0");
        $pdo->exec("UPDATE coupons SET min_order_amount = 300.00 WHERE code = 'VIP20' AND min_order_amount = 0");
    }

    $pdo->exec("
        INSERT IGNORE INTO coupons (code, discount_percent, min_order_amount, is_active) VALUES
        ('NUIT10', 10, 0.00, 1),
        ('GIFT15', 15, 150.00, 1),
        ('VIP20', 20, 300.00, 1)
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reviews (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            product_key VARCHAR(120) NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            reviewer_name VARCHAR(150) NOT NULL,
            rating TINYINT UNSIGNED NOT NULL,
            comment TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_reviews_product_key (product_key),
            CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");

    $_SESSION['nl_schema_v6'] = true;
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'phone' => $user['phone'],
        'address' => $user['address'],
    ];
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}
?>
