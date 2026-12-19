<?php
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/gamification.php';

// Lấy user mẫu (mặc định user_id = 1 là Mai Thị Lệ Đoan; có thể đổi qua URL ?user_id=2)
$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 1;

// Thông tin người dùng hiện tại
$stmtUser = $conn->prepare("
    SELECT u.*, l.title AS level_title, l.badge_color
    FROM user_levels u
    JOIN levels l ON u.current_level = l.level_number
    WHERE u.user_id = :uid
");
$stmtUser->execute([':uid' => $userId]);
$user = $stmtUser->fetch();

if (!$user) {
    die("<h3 style='color:red; font-family:sans-serif;'>Không tìm thấy người dùng có ID = $userId</h3>");
}

// Danh sách toàn bộ 10 cấp độ
$stmtLevels = $conn->query("SELECT * FROM levels ORDER BY level_number ASC");
$levels = $stmtLevels->fetchAll();

// Tính cấp độ tiếp theo
$nextLevel = null;
foreach ($levels as $lvl) {
    if ($lvl['min_posts'] > $user['total_posts']) {
        $nextLevel = $lvl;
        break;
    }
}

$totalPosts = (int)$user['total_posts'];
$maxPosts = 200; // Mốc cao nhất: Huyền thoại tri thức (200 bài)
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cấp độ & Danh hiệu - EduSolve</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8fafc;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        .level-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        }
        .level-badge {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .progress-track {
            height: 8px;
            background-color: #f1f5f9;
            border-radius: 999px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            border-radius: 999px;
            transition: width 0.4s ease;
        }
        .current-row {
            background-color: #f8fafc;
            border-radius: 12px;
            border: 1px dashed #cbd5e1;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="levels.php">
            <i class="bi bi-mortarboard-fill me-2"></i>EduSolve Gamification
        </a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link active fw-semibold" href="levels.php?user_id=<?= $userId ?>">Cấp độ & Tiến độ</a>
            <a class="nav-link" href="leaderboard.php">Bảng xếp hạng</a>
            <a class="nav-link" href="level_history.php?user_id=<?= $userId ?>">Lịch sử thăng cấp</a>
        </div>
    </div>
</nav>

<div class="container pb-5" style="max-width: 860px;">
    <!-- Thẻ tóm tắt thành tích cá nhân -->
    <div class="level-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <p class="text-muted mb-1 small text-uppercase fw-semibold">Thành tích của bạn</p>
                <h3 class="fw-bold mb-1"><?= htmlspecialchars($user['full_name']) ?></h3>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-pill px-3 py-2" style="background-color: <?= htmlspecialchars($user['badge_color']) ?>;">
                        Cấp <?= (int)$user['current_level'] ?>: <?= htmlspecialchars($user['level_title']) ?>
                    </span>
                    <span class="text-secondary fw-semibold">
                        <i class="bi bi-check-circle-fill text-success me-1"></i><?= $totalPosts ?> bài giải thành công
                    </span>
                </div>
            </div>
            <div class="text-md-end">
                <?php if ($nextLevel): ?>
                    <div class="small text-muted">Cấp tiếp theo: <strong><?= htmlspecialchars($nextLevel['title']) ?></strong></div>
                    <div class="fs-5 fw-bold text-primary">
                        Còn <?= $nextLevel['min_posts'] - $totalPosts ?> bài nữa
                    </div>
                <?php else: ?>
                    <span class="badge bg-warning text-dark fs-6 px-3 py-2">
                        <i class="bi bi-trophy-fill me-1"></i>Đã đạt cấp cao nhất!
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Danh sách 10 cấp độ danh hiệu -->
    <div class="level-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0"><i class="bi bi-bar-chart-steps me-2 text-primary"></i>Hệ thống 10 cấp độ danh hiệu</h5>
            <span class="text-muted small">Tính theo số bài giải thành công</span>
        </div>

        <div class="d-flex flex-column gap-3">
            <?php foreach ($levels as $lvl):
                $minPosts = (int)$lvl['min_posts'];
                $color = htmlspecialchars($lvl['badge_color']);
                $isCurrent = ((int)$lvl['level_number'] === (int)$user['current_level']);
                $isReached = ($totalPosts >= $minPosts);

                // Thanh độ dài mô phỏng đúng tỷ lệ mốc 0 -> 200 bài
                $barPercent = ($minPosts === 0) ? 0 : min(100, round(($minPosts / $maxPosts) * 100));
                $bgLight = $color . '20'; // Màu nền nhạt cho ô số cấp độ
            ?>
            <div class="d-flex align-items-center gap-3 p-2 <?= $isCurrent ? 'current-row' : '' ?>">
                <div class="level-badge" style="background-color: <?= $bgLight ?>; color: <?= $color ?>;">
                    <?= (int)$lvl['level_number'] ?>
                </div>
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-semibold <?= $isReached ? 'text-dark' : 'text-muted' ?>">
                            <?= htmlspecialchars($lvl['title']) ?>
                            <?php if ($isCurrent): ?>
                                <span class="badge bg-primary ms-2" style="font-size: 0.7rem;">Hiện tại</span>
                            <?php elseif ($isReached): ?>
                                <i class="bi bi-check-lg text-success ms-1"></i>
                            <?php endif; ?>
                        </span>
                        <span class="fw-semibold small <?= $isReached ? 'text-dark' : 'text-muted' ?>">
                            <?= $minPosts ?> bài
                        </span>
                    </div>
                    <div class="progress-track">
                        <div class="progress-fill" style="width: <?= $barPercent ?>%; background-color: <?= $color ?>;"></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

</body>
</html>