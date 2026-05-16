<?php
/**
 * actions/search_product.php - Xử lý tìm kiếm sản phẩm
 * Nhận GET keyword + sort → redirect về product.php với params
 * (Dùng khi form search submit thủ công, debounce JS cũng dùng cùng flow)
 */

session_start();

// ---- Kiểm tra đăng nhập ----
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Lấy tham số tìm kiếm và sắp xếp
$keyword = trim($_GET['keyword'] ?? '');
$sort    = $_GET['sort'] ?? 'newest';

// Validate sort
$validSorts = ['newest', 'oldest', 'price_asc', 'price_desc'];
if (!in_array($sort, $validSorts)) {
    $sort = 'newest';
}

// Luôn reset về trang 1 khi tìm kiếm mới
$params = array_filter([
    'keyword' => $keyword,
    'sort'    => $sort,
    'page'    => 1,
]);

header('Location: ../product.php?' . http_build_query($params));
exit;
