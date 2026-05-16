<?php
/**
 * edit_product.php - Chỉnh sửa sản phẩm
 * Chỉ cho phép sửa sản phẩm thuộc user hiện tại
 * Cập nhật updated_at = NOW() khi lưu
 */

session_start();
require_once 'config/database.php';

// ---- Kiểm tra đăng nhập ----
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId   = (int)$_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name']);

// ---- Lấy ID sản phẩm từ URL ----
$productId = (int)($_GET['id'] ?? 0);

if ($productId <= 0) {
    header('Location: product.php');
    exit;
}

$conn = getConnection();

// ---- Lấy thông tin sản phẩm (chỉ lấy sản phẩm của user hiện tại) ----
$stmt = $conn->prepare(
    "SELECT id, name, description, price FROM products
     WHERE id = ? AND user_id = ? LIMIT 1"
);
$stmt->bind_param('ii', $productId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Sản phẩm không tồn tại hoặc không thuộc user này
    $stmt->close();
    $conn->close();
    header('Location: product.php');
    exit;
}

$product = $result->fetch_assoc();
$stmt->close();

$errors   = [];
$formData = $product; // Dữ liệu hiển thị trên form

// ---- Xử lý form submit ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Lấy và làm sạch dữ liệu
    $name        = trim($_POST['name']        ?? '');
    $description = trim($_POST['description'] ?? '');
    $price       = trim($_POST['price']       ?? '');

    // Cập nhật formData để hiển thị lại
    $formData = compact('name', 'description', 'price');

    // ---- Validation ----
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

    // ---- Cập nhật database ----
    if (empty($errors)) {
        $priceVal = (float)$price;
        $descVal  = !empty($description) ? $description : null;

        // Đảm bảo chỉ cập nhật sản phẩm của user hiện tại (double check)
        $stmtUpdate = $conn->prepare(
            "UPDATE products
             SET name = ?, description = ?, price = ?, updated_at = NOW()
             WHERE id = ? AND user_id = ?"
        );
        $stmtUpdate->bind_param('ssdii', $name, $descVal, $priceVal, $productId, $userId);

        if ($stmtUpdate->execute() && $stmtUpdate->affected_rows > 0) {
            $stmtUpdate->close();
            $conn->close();
            header('Location: product.php?msg=updated');
            exit;
        } else {
            $errors[] = 'Cập nhật thất bại. Vui lòng thử lại.';
        }

        $stmtUpdate->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chỉnh sửa sản phẩm</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<!-- ---- Navbar ---- -->
<nav class="navbar">
    <div class="brand"><span>🛒</span> Quản lý sản phẩm</div>
    <ul class="nav-links">
        <li class="user-info">👋 <?= $userName ?></li>
        <li><a href="product.php">📦 Sản phẩm</a></li>
        <li><a href="logout.php" class="btn-logout">🚪 Đăng xuất</a></li>
    </ul>
</nav>

<div class="container-sm">
    <div class="card">
        <div class="card-title">✏️ Chỉnh sửa sản phẩm</div>

        <!-- Hiển thị lỗi -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?>
                    <div>⚠️ <?= htmlspecialchars($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Form chỉnh sửa -->
        <form method="POST" action="edit_product.php?id=<?= $productId ?>" novalidate>

            <div class="form-group">
                <label for="name">Tên sản phẩm <span style="color:red">*</span></label>
                <input type="text" id="name" name="name"
                       placeholder="Nhập tên sản phẩm"
                       value="<?= htmlspecialchars($formData['name'] ?? '') ?>"
                       maxlength="150" required autofocus>
            </div>

            <div class="form-group">
                <label for="description">Mô tả</label>
                <textarea id="description" name="description"
                          placeholder="Mô tả chi tiết về sản phẩm..."
                          rows="4"><?= htmlspecialchars($formData['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label for="price">Giá (VNĐ) <span style="color:red">*</span></label>
                <input type="number" id="price" name="price"
                       placeholder="0"
                       value="<?= htmlspecialchars($formData['price'] ?? '') ?>"
                       min="0" step="1000" required>
            </div>

            <div style="display:flex; gap:12px; margin-top:8px;">
                <button type="submit" class="btn btn-warning" style="flex:1; justify-content:center;">
                    💾 Cập nhật
                </button>
                <a href="product.php" class="btn btn-secondary" style="flex:1; justify-content:center;">
                    ✖ Hủy
                </a>
            </div>
        </form>
    </div>
</div>

</body>
</html>
