<?php
/**
 * signup.php - Đăng ký tài khoản mới
 */

session_start();
require_once 'includes/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: product.php');
    exit;
}

$errors   = [];
$oldInput = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';
    $confirm  = $_POST['confirm']       ?? '';
    $birthday = trim($_POST['birthday'] ?? '');
    $address  = trim($_POST['address']  ?? '');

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
    if (!empty($birthday) && !strtotime($birthday)) {
        $errors[] = 'Ngày sinh không hợp lệ.';
    }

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

        if (empty($errors)) {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $birthdayVal    = !empty($birthday) ? $birthday : null;
            $addressVal     = !empty($address)  ? $address  : null;

            $stmt = $conn->prepare(
                "INSERT INTO users (fullname, email, password, address, birthday) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param('sssss', $fullname, $email, $hashedPassword, $addressVal, $birthdayVal);
            if ($stmt->execute()) {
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

// ---- Header ----
$pageTitle = 'Đăng ký tài khoản';
$isAuth    = false;
require_once 'includes/header.php';
?>

<div class="container-sm">
    <div class="card">
        <div class="auth-header">
            <div class="logo">👤</div>
            <h2>Tạo tài khoản mới</h2>
            <p>Điền thông tin để đăng ký</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?>
                    <div>⚠️ <?= htmlspecialchars($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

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
                       placeholder="Ít nhất 6 ký tự" minlength="6" required>
            </div>
            <div class="form-group">
                <label for="confirm">Xác nhận mật khẩu <span style="color:red">*</span></label>
                <input type="password" id="confirm" name="confirm"
                       placeholder="Nhập lại mật khẩu" minlength="6" required>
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
            <button type="submit" class="btn btn-primary btn-full">✅ Đăng ký</button>
        </form>

        <div class="auth-footer">
            Đã có tài khoản? <a href="login.php">Đăng nhập ngay</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
