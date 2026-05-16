<?php
/**
 * signup.php - Đăng ký tài khoản mới
 * Kiểm tra email trùng lặp, mã hóa mật khẩu bằng password_hash()
 */

session_start();
require_once 'config/database.php';

// Nếu đã đăng nhập thì chuyển về trang sản phẩm
if (isset($_SESSION['user_id'])) {
    header('Location: product.php');
    exit;
}

$errors   = [];
$success  = '';
$oldInput = []; // Lưu lại dữ liệu cũ khi có lỗi

// ---- Xử lý form submit ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Lấy và làm sạch dữ liệu đầu vào
    $fullname = trim($_POST['fullname'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';
    $confirm  = $_POST['confirm']       ?? '';
    $birthday = trim($_POST['birthday'] ?? '');
    $address  = trim($_POST['address']  ?? '');

    // Lưu lại để hiển thị lại form
    $oldInput = compact('fullname', 'email', 'birthday', 'address');

    // ---- Validation ----
    if (empty($fullname)) {
        $errors[] = 'Họ tên không được để trống.';
    } elseif (mb_strlen($fullname) > 100) {
        $errors[] = 'Họ tên không được vượt quá 100 ký tự.';
    }

    if (empty($email)) {
        $errors[] = 'Email không được để trống.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    }

    if (empty($password)) {
        $errors[] = 'Mật khẩu không được để trống.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
    }

    if ($password !== $confirm) {
        $errors[] = 'Xác nhận mật khẩu không khớp.';
    }

    // Kiểm tra ngày sinh hợp lệ
    if (!empty($birthday) && !strtotime($birthday)) {
        $errors[] = 'Ngày sinh không hợp lệ.';
    }

    // ---- Kiểm tra email trùng lặp (dùng prepared statement) ----
    if (empty($errors)) {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = 'Email này đã được sử dụng. Vui lòng chọn email khác.';
        }
        $stmt->close();

        // ---- Lưu vào database nếu không có lỗi ----
        if (empty($errors)) {
            // Mã hóa mật khẩu bằng bcrypt
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

            $birthdayVal = !empty($birthday) ? $birthday : null;
            $addressVal  = !empty($address)  ? $address  : null;

            $stmt = $conn->prepare(
                "INSERT INTO users (fullname, email, password, address, birthday)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param('sssss', $fullname, $email, $hashedPassword, $addressVal, $birthdayVal);

            if ($stmt->execute()) {
                // Đăng ký thành công → chuyển sang login
                $stmt->close();
                $conn->close();
                header('Location: login.php?registered=1');
                exit;
            } else {
                $errors[] = 'Đăng ký thất bại. Vui lòng thử lại.';
            }
            $stmt->close();
        }

        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký tài khoản</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="brand"><span>🛒</span> Quản lý sản phẩm</div>
    <ul class="nav-links">
        <li><a href="login.php">Đăng nhập</a></li>
        <li><a href="signup.php">Đăng ký</a></li>
    </ul>
</nav>

<div class="container-sm">
    <div class="card">
        <!-- Tiêu đề -->
        <div class="auth-header">
            <div class="logo">👤</div>
            <h2>Tạo tài khoản mới</h2>
            <p>Điền thông tin để đăng ký</p>
        </div>

        <!-- Hiển thị lỗi -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <div>
                    <?php foreach ($errors as $err): ?>
                        <div>⚠️ <?= htmlspecialchars($err) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Form đăng ký -->
        <form method="POST" action="signup.php" novalidate>

            <div class="form-group">
                <label for="fullname">Họ và tên <span style="color:red">*</span></label>
                <input type="text" id="fullname" name="fullname"
                       placeholder="Nguyễn Văn A"
                       value="<?= htmlspecialchars($oldInput['fullname'] ?? '') ?>"
                       maxlength="100" required>
            </div>

            <div class="form-group">
                <label for="email">Email <span style="color:red">*</span></label>
                <input type="email" id="email" name="email"
                       placeholder="example@email.com"
                       value="<?= htmlspecialchars($oldInput['email'] ?? '') ?>"
                       maxlength="100" required>
            </div>

            <div class="form-group">
                <label for="password">Mật khẩu <span style="color:red">*</span></label>
                <input type="password" id="password" name="password"
                       placeholder="Ít nhất 6 ký tự"
                       minlength="6" required>
            </div>

            <div class="form-group">
                <label for="confirm">Xác nhận mật khẩu <span style="color:red">*</span></label>
                <input type="password" id="confirm" name="confirm"
                       placeholder="Nhập lại mật khẩu"
                       minlength="6" required>
            </div>

            <div class="form-group">
                <label for="birthday">Ngày sinh</label>
                <input type="date" id="birthday" name="birthday"
                       value="<?= htmlspecialchars($oldInput['birthday'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="address">Địa chỉ</label>
                <input type="text" id="address" name="address"
                       placeholder="Số nhà, đường, quận/huyện, tỉnh/thành phố"
                       value="<?= htmlspecialchars($oldInput['address'] ?? '') ?>"
                       maxlength="255">
            </div>

            <button type="submit" class="btn btn-primary btn-full">
                ✅ Đăng ký
            </button>
        </form>

        <div class="auth-footer">
            Đã có tài khoản? <a href="login.php">Đăng nhập ngay</a>
        </div>
    </div>
</div>

</body>
</html>
