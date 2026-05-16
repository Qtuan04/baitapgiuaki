<?php
/**
 * login.php - Đăng nhập hệ thống
 */

session_start();
require_once 'includes/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: product.php');
    exit;
}

$error    = '';
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';
    $oldEmail = $email;

    if (empty($email) || empty($password)) {
        $error = 'Vui lòng nhập đầy đủ email và mật khẩu.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } else {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT id, fullname, email, password FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_name']  = $user['fullname'];
                $_SESSION['user_email'] = $user['email'];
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

$registered = isset($_GET['registered']) && $_GET['registered'] == '1';

// ---- Header ----
$pageTitle = 'Đăng nhập';
$isAuth    = false;
require_once 'includes/header.php';
?>

<div class="container-sm">
    <div class="card">
        <div class="auth-header">
            <div class="logo">🔐</div>
            <h2>Đăng nhập</h2>
            <p>Chào mừng bạn quay trở lại!</p>
        </div>

        <?php if ($registered): ?>
            <div class="alert alert-success">🎉 Đăng ký thành công! Vui lòng đăng nhập để tiếp tục.</div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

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
                       placeholder="Nhập mật khẩu" required>
            </div>
            <button type="submit" class="btn btn-primary btn-full">🔑 Đăng nhập</button>
        </form>

        <div class="auth-footer">
            Chưa có tài khoản? <a href="signup.php">Đăng ký ngay</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
