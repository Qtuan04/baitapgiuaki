<?php
/**
 * add_product.php - Thêm sản phẩm mới
 * Chỉ cho phép user đã đăng nhập thêm sản phẩm
 * Lưu created_at và updated_at = NOW()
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

$errors   = [];
$oldInput = [];

// ---- Xử lý form submit ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Lấy và làm sạch dữ liệu
    $name        = trim($_POST['name']        ?? '');
    $description = trim($_POST['description'] ?? '');
    $price       = trim($_POST['price']       ?? '');

    $oldInput = compact('name', 'description', 'price');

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

    // ---- Lưu vào database ----
    if (empty($errors)) {
        $conn  = getConnection();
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
            // Chuyển về trang sản phẩm với thông báo thành công
            header('Location: product.php?msg=added');
            exit;
        } else {
            $errors[] = 'Thêm sản phẩm thất bại. Vui lòng thử lại.';
        }

        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thêm sản phẩm</title>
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
        <div class="card-title">➕ Thêm sản phẩm mới</div>

        <!-- Hiển thị lỗi -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?>
                    <div>⚠️ <?= htmlspecialchars($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Form thêm sản phẩm -->
        <form method="POST" action="add_product.php" novalidate>

            <div class="form-group">
                <label for="name">Tên sản phẩm <span style="color:red">*</span></label>
                <input type="text" id="name" name="name"
                       placeholder="Nhập tên sản phẩm"
                       value="<?= htmlspecialchars($oldInput['name'] ?? '') ?>"
                       maxlength="150" required autofocus>
            </div>

            <div class="form-group">
                <label for="description">Mô tả</label>
                <textarea id="description" name="description"
                          placeholder="Mô tả chi tiết về sản phẩm..."
                          rows="4"><?= htmlspecialchars($oldInput['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label for="price">Giá (VNĐ) <span style="color:red">*</span></label>
                <input type="number" id="price" name="price"
                       placeholder="0"
                       value="<?= htmlspecialchars($oldInput['price'] ?? '') ?>"
                       min="0" step="1000" required>
            </div>

            <div style="display:flex; gap:12px; margin-top:8px;">
                <button type="submit" class="btn btn-success" style="flex:1; justify-content:center;">
                    💾 Lưu sản phẩm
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
