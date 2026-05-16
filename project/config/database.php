<?php
/**
 * Cấu hình kết nối database
 * File: config/database.php
 */

// Thông tin kết nối MySQL
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Thay đổi theo cấu hình của bạn
define('DB_PASS', '123456');      // Password MySQL Laragon
define('DB_NAME', 'db_products');
define('DB_CHARSET', 'utf8mb4');

/**
 * Hàm kết nối đến database db_products
 * @return mysqli
 */
function getConnection(): mysqli {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        die('<div style="color:red;padding:20px;">Kết nối database thất bại: ' . htmlspecialchars($conn->connect_error) . '</div>');
    }

    // Đặt charset UTF-8 để hỗ trợ tiếng Việt
    $conn->set_charset(DB_CHARSET);

    return $conn;
}

/**
 * Hàm kết nối đến MySQL (không chọn database - dùng cho init.php)
 * @return mysqli
 */
function getConnectionNoDB(): mysqli {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

    if ($conn->connect_error) {
        die('<div style="color:red;padding:20px;">Kết nối MySQL thất bại: ' . htmlspecialchars($conn->connect_error) . '</div>');
    }

    $conn->set_charset(DB_CHARSET);

    return $conn;
}
