<?php
/**
 * includes/db.php - Kết nối database
 */

define('DB_HOST',    'localhost');
define('DB_USER',    'root');
define('DB_PASS',    '123456');
define('DB_NAME',    'db_products');
define('DB_CHARSET', 'utf8mb4');

/**
 * Kết nối đến database db_products
 */
function getConnection(): mysqli {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die('<div style="color:red;padding:20px;">Kết nối database thất bại: ' . htmlspecialchars($conn->connect_error) . '</div>');
    }
    $conn->set_charset(DB_CHARSET);
    return $conn;
}

/**
 * Kết nối MySQL không chọn database (dùng cho init.php)
 */
function getConnectionNoDB(): mysqli {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
    if ($conn->connect_error) {
        die('<div style="color:red;padding:20px;">Kết nối MySQL thất bại: ' . htmlspecialchars($conn->connect_error) . '</div>');
    }
    $conn->set_charset(DB_CHARSET);
    return $conn;
}
