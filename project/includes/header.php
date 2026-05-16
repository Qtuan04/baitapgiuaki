<?php
/**
 * includes/header.php - Header dùng chung cho toàn bộ trang
 * Biến cần truyền vào trước khi include:
 *   $pageTitle  (string) - tiêu đề tab trình duyệt
 *   $isAuth     (bool)   - true nếu trang cần đăng nhập (hiện navbar có user info)
 */

$pageTitle = $pageTitle ?? 'Quản lý sản phẩm';
$isAuth    = $isAuth    ?? false;
$userName  = $userName  ?? '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= $isAuth ? '' : '' ?>assets/style.css">
</head>
<body>

<nav class="navbar">
    <div class="brand"><span>🛒</span> Quản lý sản phẩm</div>
    <ul class="nav-links">
        <?php if ($isAuth && $userName): ?>
            <li class="user-info">👋 Xin chào, <strong><?= htmlspecialchars($userName) ?></strong></li>
            <li><a href="product.php">📦 Sản phẩm</a></li>
            <li><a href="logout.php" class="btn-logout">🚪 Đăng xuất</a></li>
        <?php else: ?>
            <li><a href="login.php">Đăng nhập</a></li>
            <li><a href="signup.php">Đăng ký</a></li>
        <?php endif; ?>
    </ul>
</nav>
