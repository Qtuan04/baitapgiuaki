<?php
/**
 * init.php - Khởi tạo cơ sở dữ liệu và bảng
 * Chạy file này một lần để tạo database và các bảng cần thiết
 */

require_once 'config/database.php';

$message = '';
$messageType = '';

// Xử lý khi nhấn nút "Khởi tạo dữ liệu"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['init'])) {

    // Kết nối MySQL không chọn database
    $conn = getConnectionNoDB();

    // ---- Tạo database ----
    $sqlCreateDB = "CREATE DATABASE IF NOT EXISTS `db_products`
                    CHARACTER SET utf8mb4
                    COLLATE utf8mb4_unicode_ci";

    if (!$conn->query($sqlCreateDB)) {
        $message = 'Lỗi tạo database: ' . htmlspecialchars($conn->error);
        $messageType = 'error';
    } else {
        // Chọn database vừa tạo
        $conn->select_db('db_products');

        // ---- Tạo bảng users ----
        $sqlUsers = "CREATE TABLE IF NOT EXISTS `users` (
            `id`        INT AUTO_INCREMENT PRIMARY KEY,
            `fullname`  VARCHAR(100)  NOT NULL,
            `email`     VARCHAR(100)  NOT NULL UNIQUE,
            `password`  VARCHAR(255)  NOT NULL,
            `address`   VARCHAR(255)  DEFAULT NULL,
            `birthday`  DATE          DEFAULT NULL,
            `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        // ---- Tạo bảng products ----
        $sqlProducts = "CREATE TABLE IF NOT EXISTS `products` (
            `id`          INT AUTO_INCREMENT PRIMARY KEY,
            `user_id`     INT           NOT NULL,
            `name`        VARCHAR(150)  NOT NULL,
            `description` TEXT          DEFAULT NULL,
            `price`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `created_at`  DATETIME      DEFAULT CURRENT_TIMESTAMP,
            `updated_at`  DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT `fk_products_user`
                FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        if (!$conn->query($sqlUsers)) {
            $message = 'Lỗi tạo bảng users: ' . htmlspecialchars($conn->error);
            $messageType = 'error';
        } elseif (!$conn->query($sqlProducts)) {
            $message = 'Lỗi tạo bảng products: ' . htmlspecialchars($conn->error);
            $messageType = 'error';
        } else {
            $message = '✅ Tạo database <strong>db_products</strong> và các bảng thành công! Bạn có thể <a href="signup.php">đăng ký tài khoản</a> ngay bây giờ.';
            $messageType = 'success';
        }
    }

    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Khởi tạo hệ thống</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<!-- Navbar đơn giản -->
<nav class="navbar">
    <div class="brand">
        <span>🛒</span> Quản lý sản phẩm
    </div>
    <ul class="nav-links">
        <li><a href="login.php">Đăng nhập</a></li>
        <li><a href="signup.php">Đăng ký</a></li>
    </ul>
</nav>

<div class="container-sm">
    <div class="card">
        <div class="init-box">
            <div class="init-icon">🗄️</div>
            <h1>Khởi tạo cơ sở dữ liệu</h1>
            <p>
                Hệ thống quản lý sản phẩm<br>
                Nhấn nút bên dưới để tạo database <strong>db_products</strong>
                và các bảng cần thiết (<strong>users</strong>, <strong>products</strong>).
            </p>

            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'error' ?>">
                    <?= $message /* Đã được escape hoặc là HTML tin cậy */ ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="init.php">
                <button type="submit" name="init" class="btn btn-primary btn-full">
                    🚀 Khởi tạo dữ liệu
                </button>
            </form>

            <hr class="divider">

            <!-- Thông tin SQL sẽ được tạo -->
            <div style="text-align:left; margin-top:10px;">
                <p style="font-size:0.85rem; color:#888; margin-bottom:8px;">Các lệnh SQL sẽ được thực thi:</p>
                <pre style="background:#f5f5f5; padding:14px; border-radius:8px; font-size:0.78rem; overflow-x:auto; text-align:left; color:#333; line-height:1.6;">
CREATE DATABASE IF NOT EXISTS db_products;

CREATE TABLE IF NOT EXISTS users (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  fullname  VARCHAR(100) NOT NULL,
  email     VARCHAR(100) NOT NULL UNIQUE,
  password  VARCHAR(255) NOT NULL,
  address   VARCHAR(255),
  birthday  DATE
);

CREATE TABLE IF NOT EXISTS products (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  name        VARCHAR(150) NOT NULL,
  description TEXT,
  price       DECIMAL(10,2) NOT NULL,
  created_at  DATETIME,
  updated_at  DATETIME,
  FOREIGN KEY (user_id) REFERENCES users(id)
);</pre>
            </div>
        </div>
    </div>
</div>

</body>
</html>
