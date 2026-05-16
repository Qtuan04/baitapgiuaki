<?php
/**
 * actions/delete_product.php - Xử lý xóa sản phẩm
 * Chỉ xóa sản phẩm thuộc user hiện tại
 * Confirm đã được xử lý bằng modal JS ở product.php
 */

session_start();
require_once __DIR__ . '/../includes/db.php';

// ---- Kiểm tra đăng nhập ----
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId    = (int)$_SESSION['user_id'];
$productId = (int)($_GET['id'] ?? 0);

// Giữ lại tham số phân trang / tìm kiếm để redirect đúng trang
$keyword = trim($_GET['keyword'] ?? '');
$sort    = $_GET['sort'] ?? 'newest';
$page    = max(1, (int)($_GET['page'] ?? 1));

$redirectParams = array_filter([
    'keyword' => $keyword,
    'sort'    => $sort,
    'page'    => $page,
    'msg'     => 'deleted',
]);
$redirectUrl = '../product.php?' . http_build_query($redirectParams);

if ($productId <= 0) {
    header('Location: ../product.php');
    exit;
}

$conn = getConnection();

// ---- Xóa sản phẩm (double-check user_id để bảo mật) ----
$stmt = $conn->prepare("DELETE FROM products WHERE id = ? AND user_id = ?");
$stmt->bind_param('ii', $productId, $userId);
$stmt->execute();

$stmt->close();
$conn->close();

header('Location: ' . $redirectUrl);
exit;
