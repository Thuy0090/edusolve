<?php
require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? 'EduSolve';
$navUser = currentUser();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link href="assets/css/style.css" rel="stylesheet">

    <script>
        window.MathJax = {
            tex: {
                inlineMath: [
                    ['$', '$'],
                    ['\\(', '\\)']
                ]
            }
        };
    </script>

    <script defer
            src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js">
    </script>

</head>

<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">

    <div class="container">

        <a class="navbar-brand fw-bold" href="index.php">
            <i class="bi bi-mortarboard-fill"></i>
            EduSolve
        </a>

        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Mở menu">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <ul class="navbar-nav me-auto">

                <li class="nav-item">
                    <a class="nav-link" href="index.php">
                        Trang chủ
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="questions.php">
                        Câu hỏi
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="subjects.php">
                        Môn học
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="ask.php">
                        Đặt câu hỏi
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="levels.php">
                        <i class="bi bi-bar-chart-steps"></i>
                        Cấp độ
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="leaderboard.php">
                        <i class="bi bi-trophy"></i>
                        Bảng xếp hạng
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="level_history.php">
                        <i class="bi bi-clock-history"></i>
                        Lịch sử cấp
                    </a>
                </li>

            </ul>

            <div class="d-flex flex-wrap align-items-center gap-2">

                <?php if (isLoggedIn()): ?>

                    <a href="profile.php"
                       class="btn btn-outline-light">

                        <i class="bi bi-person-circle"></i>

                        <?= htmlspecialchars($navUser['full_name']) ?>

                    </a>

                    <a href="logout.php"
                       class="btn btn-light">

                        <i class="bi bi-box-arrow-right"></i>
                        Đăng xuất

                    </a>

                <?php else: ?>

                    <a href="login.php"
                       class="btn btn-outline-light">
                        Đăng nhập
                    </a>

                    <a href="register.php"
                       class="btn btn-light">
                        Đăng ký
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>

</nav>