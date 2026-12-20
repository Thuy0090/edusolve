<?php
$pageTitle = 'Bảng xếp hạng - EduSolve';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/level_functions.php';

$conn = getDbConnection();

// Lấy danh sách người dùng sắp xếp theo số bài giải thành công giảm dần
$stmt = $conn->query("
    SELECT 
        u.UserId,
        u.FullName,
        u.SolvedCount,
        l.LevelNumber,
        l.Title AS LevelTitle
    FROM Users u
    JOIN Levels l ON u.CurrentLevelId = l.LevelId
    WHERE u.IsActive = 1
    ORDER BY u.SolvedCount DESC, u.CreatedAt ASC
");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<style>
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

<main class="container py-4">
    <div class="row">

        <?php require __DIR__ . '/includes/sidebar.php'; ?>

        <section class="col-lg-9 col-md-8">
            <div class="board-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <h4 class="fw-bold mb-0">
                        <i class="bi bi-trophy-fill text-warning me-2"></i>Bảng xếp hạng thành viên
                    </h4>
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
                            <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Chưa có dữ liệu thành viên.
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($users as $index => $u):
                                $rank = $index + 1;
                                $rankClass = ($rank === 1) ? 'rank-1' : (($rank === 2) ? 'rank-2' : (($rank === 3) ? 'rank-3' : 'rank-other'));
                                $badgeColor = getLevelBadgeColor((int)$u['LevelNumber']);
                            ?>
                            <tr>
                                <td>
                                    <span class="rank-badge <?= $rankClass ?>">
                                        <?= $rank ?>
                                    </span>
                                </td>
                                <td class="fw-semibold"><?= htmlspecialchars($u['FullName']) ?></td>
                                <td>
                                    <span class="badge rounded-pill px-3 py-2" style="background-color: <?= $badgeColor ?>;">
                                        Cấp <?= (int)$u['LevelNumber'] ?>: <?= htmlspecialchars($u['LevelTitle']) ?>
                                    </span>
                                </td>
                                <td class="text-end fw-bold text-primary"><?= (int)$u['SolvedCount'] ?> bài</td>
                                <td class="text-end">
                                    <a href="levels.php?user_id=<?= (int)$u['UserId'] ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                                        Xem
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>