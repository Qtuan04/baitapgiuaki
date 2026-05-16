<?php
/**
 * delete_product.php - Xóa sản phẩm
 * Chỉ xóa sản phẩm thuộc user hiện tại
 * Có confirm JavaScript trước khi xóa (xử lý ở product.php)
 * File này chỉ thực hiện xóa và redirect
 */

session_start();
require_once 'config/database.php';

// ---- Kiểm tra đăng nhập ----
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId    = (int)$_SESSION['user_id'];
$productId = (int)($_GET['id'] ?? 0);

// Lấy lại tham số để redirect về đúng trang
$keyword = trim($_GET['keyword'] ?? '');
$sort    = $_GET['sort']    ?? 'newest';
$page    = max(1, (int)($_GET['page'] ?? 1));

// Xây dựng URL redirect
$redirectParams = array_filter([
    'keyword' => $keyword,
    'sort'    => $sort,
    'page'    => $page,
    'msg'     => 'deleted',
]);
$redirectUrl = 'product.php?' . http_build_query($redirectParams);

// ---- Kiểm tra ID hợp lệ ----
if ($productId <= 0) {
    header('Location: product.php');
    exit;
}

$conn = getConnection();

// ---- Xóa sản phẩm (chỉ xóa nếu thuộc user hiện tại - bảo mật) ----
$stmt = $conn->prepare(
    "DELETE FROM products WHERE id = ? AND user_id = ?"
);
$stmt->bind_param('ii', $productId, $userId);
$stmt->execute();

// Kiểm tra có xóa được không
if ($stmt->affected_rows === 0) {
    // Sản phẩm không tồn tại hoặc không thuộc user này
    $stmt->close();
    $conn->close();
    header('Location: product.php');
    exit;
}

$stmt->close();
$conn->close();

// Chuyển về trang sản phẩm với thông báo thành công
header('Location: ' . $redirectUrl);
exit;
