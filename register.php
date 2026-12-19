<?php
// register.php
require_once __DIR__ . '/includes/auth.php';
<<<<<<< Updated upstream
// Khi có config/database.php trả về biến $pdo (PDO instance cho SQL Server):
// require_once __DIR__ . '/config/database.php';
=======
require_once __DIR__ . '/config/database.php';
$pdo = getDbConnection();
>>>>>>> Stashed changes

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$old = [
    'full_name' => '',
    'email'     => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng tải lại trang.';
    }

    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    $old['full_name'] = $fullName;
    $old['email']     = $email;

    if ($fullName === '' || mb_strlen($fullName) < 2) {
        $errors[] = 'Họ và tên phải có ít nhất 2 ký tự.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Địa chỉ email không hợp lệ.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Mật khẩu xác nhận không khớp.';
    }

    if (empty($errors)) {
        if (!isset($pdo) || !($pdo instanceof PDO)) {
            $errors[] = 'Chưa cấu hình kết nối cơ sở dữ liệu ($pdo). Vui lòng kết nối config/database.php.';
        } else {
            // Kiểm tra email trùng
<<<<<<< Updated upstream
            $stmtCheck = $pdo->prepare('SELECT TOP 1 UserID FROM Users WHERE Email = :email');
=======
            $stmtCheck = $pdo->prepare('SELECT TOP 1 UserId FROM Users WHERE Email = :email');
>>>>>>> Stashed changes
            $stmtCheck->execute([':email' => $email]);

            if ($stmtCheck->fetch(PDO::FETCH_ASSOC)) {
                $errors[] = 'Email này đã được đăng ký.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $stmtInsert = $pdo->prepare('
                    INSERT INTO Users (FullName, Email, PasswordHash, Role, IsActive, CreatedAt)
                    VALUES (:full_name, :email, :password_hash, :role, 1, GETDATE())
                ');
                $stmtInsert->execute([
                    ':full_name'     => $fullName,
                    ':email'         => $email,
                    ':password_hash' => $passwordHash,
<<<<<<< Updated upstream
                    ':role'          => 'User',
=======
                    ':role'          => 'Student',
>>>>>>> Stashed changes
                ]);

                header('Location: login.php?registered=1');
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
    <title>Đăng ký - EduSolve</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h4 class="mb-3 text-center">Đăng ký tài khoản EduSolve</h4>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="register.php" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                        <div class="mb-3">
                            <label class="form-label">Họ và tên</label>
                            <input type="text" name="full_name" class="form-control" required
                                   value="<?= htmlspecialchars($old['full_name'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?= htmlspecialchars($old['email'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Mật khẩu</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nhập lại mật khẩu</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Đăng ký</button>
                    </form>

                    <hr>
                    <p class="text-center mb-0">
                        Đã có tài khoản? <a href="login.php">Đăng nhập</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>