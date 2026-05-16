<?php
/**
 * actions/add_product.php - Xử lý thêm sản phẩm mới
 * Nhận POST từ product.php (form thêm sản phẩm)
 * Sau khi xử lý redirect về product.php
 */

session_start();
require_once __DIR__ . '/../includes/db.php';

// ---- Kiểm tra đăng nhập ----
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// ---- Chỉ chấp nhận POST ----
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../product.php');
    exit;
}

$userId      = (int)$_SESSION['user_id'];
$name        = trim($_POST['name']        ?? '');
$description = trim($_POST['description'] ?? '');
$price       = trim($_POST['price']       ?? '');

// ---- Validation ----
$errors = [];

if (empty($name)) {
    $errors[] = 'Tên sản phẩm không được để trống.';
} elseif (mb_strlen($name) > 150) {
    $errors[] = 'Tên sản phẩm không được vượt quá 150 ký tự.';
}

if ($price === '') {
    $errors[] = 'Giá sản phẩm không được để trống.';
} elseif (!is_numeric($price) || (float)$price < 0) {
    $errors[] = 'Giá sản phẩm phải là số không âm.';
}

// Nếu có lỗi → trả về product.php kèm thông báo lỗi qua session
if (!empty($errors)) {
    $_SESSION['form_errors']  = $errors;
    $_SESSION['form_oldInput'] = compact('name', 'description', 'price');
    $_SESSION['form_action']  = 'add';
    header('Location: ../product.php?action=add');
    exit;
}

// ---- Lưu vào database ----
$conn     = getConnection();
$priceVal = (float)$price;
$descVal  = !empty($description) ? $description : null;

$stmt = $conn->prepare(
    "INSERT INTO products (user_id, name, description, price, created_at, updated_at)
     VALUES (?, ?, ?, ?, NOW(), NOW())"
);
$stmt->bind_param('issd', $userId, $name, $descVal, $priceVal);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    header('Location: ../product.php?msg=added');
    exit;
}

$stmt->close();
$conn->close();

// Lỗi DB
$_SESSION['form_errors'] = ['Thêm sản phẩm thất bại. Vui lòng thử lại.'];
$_SESSION['form_action'] = 'add';
header('Location: ../product.php?action=add');
exit;
