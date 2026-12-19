<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ sơ cá nhân - EduSolve</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width: 600px;">
        <div class="card-body p-4">
            <h4 class="mb-3">Hồ sơ cá nhân</h4>
            <p><strong>Họ và tên:</strong> <?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Vai trò:</strong> <?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?></p>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Đăng xuất</a>
        </div>
    </div>
</div>
</body>
</html>