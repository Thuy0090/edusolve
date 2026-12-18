<?php
// login.php
require_once __DIR__ . '/includes/auth.php';
// Khi có config/database.php trả về biến $pdo:
// require_once __DIR__ . '/config/database.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$email  = '';
$registeredSuccess = isset($_GET['registered']) && $_GET['registered'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng tải lại trang.';
    }

    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Vui lòng nhập email hợp lệ.';
    }
    if ($password === '') {
        $errors[] = 'Vui lòng nhập mật khẩu.';
    }

    if (empty($errors)) {
        if (!isset($pdo) || !($pdo instanceof PDO)) {
            $errors[] = 'Chưa cấu hình kết nối cơ sở dữ liệu ($pdo). Vui lòng kết nối config/database.php.';
        } else {
            $stmt = $pdo->prepare('
                SELECT TOP 1 UserID, FullName, Email, PasswordHash, Role, IsActive
                FROM Users
                WHERE Email = :email
            ');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($password, (string)$user['PasswordHash'])) {
                $errors[] = 'Email hoặc mật khẩu không chính xác.';
            } elseif (isset($user['IsActive']) && (int)$user['IsActive'] === 0) {
                $errors[] = 'Tài khoản hiện đang bị khóa. Vui lòng liên hệ quản trị viên.';
            } else {
                loginUser($user);
                header('Location: index.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - EduSolve</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h4 class="mb-3 text-center">Đăng nhập EduSolve</h4>

                    <?php if ($registeredSuccess): ?>
                        <div class="alert alert-success">
                            Đăng ký thành công! Bạn có thể đăng nhập ngay bây giờ.
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="login.php" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Mật khẩu</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Đăng nhập</button>
                    </form>

                    <hr>
                    <p class="text-center mb-0">
                        Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>