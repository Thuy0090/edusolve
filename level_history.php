<?php
// Kết nối cơ sở dữ liệu SQL Server
require_once __DIR__ . '/config/database.php';
$conn = getDbConnection();

// Lấy user_id từ URL (mặc định là 1 để test nếu chưa truyền)
$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 1;

$userInfo = null;
$history  = [];
$errorMsg = '';

try {
    // Lấy thông tin người dùng hiện tại từ bảng Users và Levels
    $stmtUser = $conn->prepare("
        SELECT u.UserId, u.FullName, u.SolvedCount, l.LevelNumber, l.Title
        FROM Users u
        LEFT JOIN Levels l ON u.CurrentLevelId = l.LevelId
        WHERE u.UserId = :uid
    ");
    $stmtUser->execute([':uid' => $userId]);
    $userInfo = $stmtUser->fetch(PDO::FETCH_ASSOC);

    // Lấy lịch sử thăng cấp từ bảng LevelHistory và Levels
    $stmtHist = $conn->prepare("
        SELECT lh.OldLevelId, lh.NewLevelId, lh.SolvedCountAtChange, lh.Reason, lh.ChangedAt,
               l1.LevelNumber AS OldLevelNumber, l1.Title AS OldLevelTitle,
               l2.LevelNumber AS NewLevelNumber, l2.Title AS NewLevelTitle
        FROM LevelHistory lh
        LEFT JOIN Levels l1 ON lh.OldLevelId = l1.LevelId
        LEFT JOIN Levels l2 ON lh.NewLevelId = l2.LevelId
        WHERE lh.UserId = :uid
        ORDER BY lh.ChangedAt DESC
    ");
    $stmtHist->execute([':uid' => $userId]);
    $history = $stmtHist->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $errorMsg = 'Lỗi truy vấn dữ liệu: ' . htmlspecialchars($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử thăng cấp - EduSolve</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">EduSolve</a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="index.php">Trang chủ</a>
            <a class="nav-link" href="levels.php?user_id=<?= $userId ?>">Cấp độ & Tiến độ</a>
            <a class="nav-link" href="leaderboard.php">Bảng xếp hạng</a>
            <a class="nav-link active fw-bold" href="level_history.php?user_id=<?= $userId ?>">Lịch sử thăng cấp</a>
        </div>
    </div>
</nav>

<div class="container mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Lịch sử thăng cấp</h3>
        <a href="levels.php?user_id=<?= $userId ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Quay lại Cấp độ
        </a>
    </div>

    <?php if ($errorMsg): ?>
        <div class="alert alert-danger"><?= $errorMsg ?></div>
    <?php endif; ?>

    <?php if ($userInfo): ?>
        <div class="card shadow-sm mb-4">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="text-muted small">
                        Thành viên: <strong><?= htmlspecialchars($userInfo['FullName']) ?></strong> (#<?= (int)$userInfo['UserId'] ?>)
                    </div>
                    <h5 class="mb-0 mt-1">
                        Cấp độ hiện tại: <span class="badge bg-primary">Level <?= (int)($userInfo['LevelNumber'] ?? 1) ?></span>
                        <strong><?= htmlspecialchars($userInfo['Title'] ?? 'Chưa xác định') ?></strong>
                    </h5>
                </div>
                <div class="text-end">
                    <div class="text-muted small">Tổng bài giải thành công</div>
                    <div class="fs-4 fw-bold text-success"><?= (int)$userInfo['SolvedCount'] ?> bài</div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">
            Nhật ký thay đổi và thăng cấp
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Thời gian</th>
                        <th>Sự kiện</th>
                        <th>Chuyển đổi cấp độ</th>
                        <th class="text-center">Số bài lúc đổi</th>
                        <th>Lý do ghi nhận</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                Chưa có lịch sử thăng cấp nào cho thành viên này.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($history as $row): ?>
                            <?php
                                $oldNum = (int)($row['OldLevelNumber'] ?? $row['OldLevelId']);
                                $newNum = (int)($row['NewLevelNumber'] ?? $row['NewLevelId']);
                                $isLevelUp = ($newNum > $oldNum);
                                $changedAt = !empty($row['ChangedAt']) ? date('d/m/Y H:i', strtotime($row['ChangedAt'])) : '—';
                            ?>
                            <tr>
                                <td class="text-nowrap"><?= $changedAt ?></td>
                                <td>
                                    <?php if ($isLevelUp): ?>
                                        <span class="badge bg-warning text-dark">
                                            <i class="bi bi-trophy-fill me-1"></i>Thăng cấp
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Cập nhật</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    Level <?= $oldNum ?> (<?= htmlspecialchars($row['OldLevelTitle'] ?? '') ?>)
                                    <?php if ($isLevelUp): ?>
                                        <i class="bi bi-arrow-right mx-1 text-success"></i>
                                        <strong class="text-success">
                                            Level <?= $newNum ?> (<?= htmlspecialchars($row['NewLevelTitle'] ?? '') ?>)
                                        </strong>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-success"><?= (int)$row['SolvedCountAtChange'] ?> bài</span>
                                </td>
                                <td><?= htmlspecialchars($row['Reason'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>