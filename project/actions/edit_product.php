<?php
/**
 * actions/edit_product.php - Xử lý cập nhật sản phẩm
 * Nhận POST từ product.php (form sửa sản phẩm)
 * Chỉ cập nhật sản phẩm thuộc user hiện tại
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

$userId    = (int)$_SESSION['user_id'];
$productId = (int)($_POST['id'] ?? 0);

if ($productId <= 0) {
    header('Location: ../product.php');
    exit;
}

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

if (!empty($errors)) {
    $_SESSION['form_errors']   = $errors;
    $_SESSION['form_oldInput'] = compact('name', 'description', 'price');
    $_SESSION['form_action']   = 'edit';
    $_SESSION['form_editId']   = $productId;
    header('Location: ../product.php?action=edit&id=' . $productId);
    exit;
}

// ---- Cập nhật database (chỉ sản phẩm của user hiện tại) ----
$conn     = getConnection();
$priceVal = (float)$price;
$descVal  = !empty($description) ? $description : null;

$stmt = $conn->prepare(
    "UPDATE products
     SET name = ?, description = ?, price = ?, updated_at = NOW()
     WHERE id = ? AND user_id = ?"
);
$stmt->bind_param('ssdii', $name, $descVal, $priceVal, $productId, $userId);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    $stmt->close();
    $conn->close();
    header('Location: ../product.php?msg=updated');
    exit;
}

$stmt->close();
$conn->close();

$_SESSION['form_errors']  = ['Cập nhật thất bại. Vui lòng thử lại.'];
$_SESSION['form_action']  = 'edit';
$_SESSION['form_editId']  = $productId;
header('Location: ../product.php?action=edit&id=' . $productId);
exit;
