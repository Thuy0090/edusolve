<?php
require_once __DIR__ . '/includes/database.php';

// Lấy danh sách người dùng sắp xếp theo tổng số bài giảm dần
$stmt = $conn->query("
    SELECT u.user_id, u.full_name, u.current_level, u.total_posts, l.title AS level_title, l.badge_color
    FROM user_levels u
    JOIN levels l ON u.current_level = l.level_number
    ORDER BY u.total_posts DESC, u.updated_at ASC
");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bảng xếp hạng - EduSolve</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8fafc;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        .board-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        }
        .rank-badge {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }
        .rank-1 { background-color: #fef3c7; color: #b45309; }
        .rank-2 { background-color: #e2e8f0; color: #475569; }
        .rank-3 { background-color: #ffedd5; color: #c2410c; }
        .rank-other { background-color: #f1f5f9; color: #64748b; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="levels.php">
            <i class="bi bi-mortarboard-fill me-2"></i>EduSolve Gamification
        </a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="levels.php">Cấp độ & Tiến độ</a>
            <a class="nav-link active fw-semibold" href="leaderboard.php">Bảng xếp hạng</a>
            <a class="nav-link" href="level_history.php">Lịch sử thăng cấp</a>
        </div>
    </div>
</nav>

<div class="container pb-5" style="max-width: 860px;">
    <div class="board-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0"><i class="bi bi-trophy-fill text-warning me-2"></i>Bảng xếp hạng thành viên</h4>
            <span class="text-muted small">Xếp theo số bài giải thành công</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 80px;">Hạng</th>
                        <th>Thành viên</th>
                        <th>Cấp độ & Danh hiệu</th>
                        <th class="text-end">Số bài giải</th>
                        <th class="text-end" style="width: 110px;">Chi tiết</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $index => $u):
                        $rank = $index + 1;
                        $rankClass = ($rank === 1) ? 'rank-1' : (($rank === 2) ? 'rank-2' : (($rank === 3) ? 'rank-3' : 'rank-other'));
                    ?>
                    <tr>
                        <td>
                            <span class="rank-badge <?= $rankClass ?>">
                                <?= $rank ?>
                            </span>
                        </td>
                        <td class="fw-semibold"><?= htmlspecialchars($u['full_name']) ?></td>
                        <td>
                            <span class="badge rounded-pill px-3 py-2" style="background-color: <?= htmlspecialchars($u['badge_color']) ?>;">
                                Cấp <?= (int)$u['current_level'] ?>: <?= htmlspecialchars($u['level_title']) ?>
                            </span>
                        </td>
                        <td class="text-end fw-bold text-primary"><?= (int)$u['total_posts'] ?> bài</td>
                        <td class="text-end">
                            <a href="levels.php?user_id=<?= (int)$u['user_id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                                Xem
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>