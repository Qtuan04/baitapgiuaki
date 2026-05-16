<?php
/**
 * logout.php - Đăng xuất khỏi hệ thống
 * Hủy toàn bộ session và chuyển về trang login
 */

session_start();

// Xóa tất cả biến session
$_SESSION = [];

// Xóa cookie session nếu có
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

// Hủy session
session_destroy();

// Chuyển về trang đăng nhập
header('Location: login.php');
exit;
