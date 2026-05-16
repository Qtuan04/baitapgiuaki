<?php
/**
 * login.php - Đăng nhập hệ thống
 * Xác thực bằng email + password, dùng password_verify()
 * Lưu thông tin user vào session sau khi đăng nhập thành công
 */

session_start();
require_once 'config/database.php';

// Nếu đã đăng nhập thì chuyển về trang sản phẩm
if (isset($_SESSION['user_id'])) {
    header('Location: product.php');
    exit;
}

$error   = '';
$oldEmail = '';

// ---- Xử lý form submit ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';
    $oldEmail = $email;

    // Validation cơ bản
    if (empty($email) || empty($password)) {
        $error = 'Vui lòng nhập đầy đủ email và mật khẩu.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } else {
        // Truy vấn user theo email (prepared statement chống SQL Injection)
        $conn = getConnection();
        $stmt = $conn->prepare(
            "SELECT id, fullname, email, password FROM users WHERE email = ? LIMIT 1"
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Kiểm tra mật khẩu bằng password_verify()
            if (password_verify($password, $user['password'])) {
                // Đăng nhập thành công → lưu session
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['fullname'];
                $_SESSION['user_email']= $user['email'];

                // Tái tạo session ID để chống session fixation
                session_regenerate_id(true);

                $stmt->close();
                $conn->close();

                header('Location: product.php');
                exit;
            } else {
                $error = 'Mật khẩu không đúng. Vui lòng thử lại.';
            }
        } else {
            $error = 'Email không tồn tại trong hệ thống.';
        }

        $stmt->close();
        $conn->close();
    }
}

// Thông báo sau khi đăng ký thành công
$registered = isset($_GET['registered']) && $_GET['registered'] == '1';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập</title>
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
            <div class="logo">🔐</div>
            <h2>Đăng nhập</h2>
            <p>Chào mừng bạn quay trở lại!</p>
        </div>

        <!-- Thông báo đăng ký thành công -->
        <?php if ($registered): ?>
            <div class="alert alert-success">
                🎉 Đăng ký thành công! Vui lòng đăng nhập để tiếp tục.
            </div>
        <?php endif; ?>

        <!-- Thông báo lỗi -->
        <?php if ($error): ?>
            <div class="alert alert-error">
                ⚠️ <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Form đăng nhập -->
        <form method="POST" action="login.php" novalidate>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email"
                       placeholder="example@email.com"
                       value="<?= htmlspecialchars($oldEmail) ?>"
                       required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Mật khẩu</label>
                <input type="password" id="password" name="password"
                       placeholder="Nhập mật khẩu"
                       required>
            </div>

            <button type="submit" class="btn btn-primary btn-full">
                🔑 Đăng nhập
            </button>
        </form>

        <div class="auth-footer">
            Chưa có tài khoản? <a href="signup.php">Đăng ký ngay</a>
        </div>
    </div>
</div>

</body>
</html>
