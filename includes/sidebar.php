<?php
require_once __DIR__ . '/../config/database.php';

$sidebarSubjects = [];
$sidebarError = false;

try {
    $sidebarPdo = getDbConnection();

    $sidebarSubjects = $sidebarPdo->query(
        "SELECT SubjectId, SubjectName
         FROM dbo.Subjects
         ORDER BY SubjectId"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    error_log($e->getMessage());
    $sidebarError = true;
}
?>

<aside class="col-lg-3 col-md-4 mb-4">

    <div class="card shadow-sm mb-3">

        <div class="card-body">

            <h6 class="fw-bold mb-3">Điều hướng</h6>

            <div class="list-group list-group-flush">

                <a href="index.php"
                   class="list-group-item list-group-item-action">
                    <i class="bi bi-house me-2"></i>
                    Trang chủ
                </a>

                <a href="questions.php"
                   class="list-group-item list-group-item-action">
                    <i class="bi bi-chat-dots me-2"></i>
                    Câu hỏi
                </a>

                <a href="subjects.php"
                   class="list-group-item list-group-item-action">
                    <i class="bi bi-book me-2"></i>
                    Môn học
                </a>

                <a href="ask.php"
                   class="list-group-item list-group-item-action">
                    <i class="bi bi-plus-circle me-2"></i>
                    Đặt câu hỏi
                </a>

                <a href="profile.php"
                   class="list-group-item list-group-item-action">
                    <i class="bi bi-person me-2"></i>
                    Hồ sơ cá nhân
                </a>

                <a href="levels.php"
                   class="list-group-item list-group-item-action">
                    <i class="bi bi-bar-chart-steps me-2"></i>
                    Cấp độ & Tiến độ
                </a>

                <a href="leaderboard.php"
                   class="list-group-item list-group-item-action">
                    <i class="bi bi-trophy me-2"></i>
                    Bảng xếp hạng
                </a>

                <a href="level_history.php"
                   class="list-group-item list-group-item-action">
                    <i class="bi bi-clock-history me-2"></i>
                    Lịch sử thăng cấp
                </a>

            </div>

        </div>

    </div>

    <div class="card shadow-sm mb-3">

        <div class="card-body">

            <h6 class="fw-bold mb-3">Môn học</h6>

            <div class="list-group list-group-flush">

                <?php if ($sidebarError): ?>

                    <small class="text-muted">
                        Không thể tải môn học.
                    </small>

                <?php endif; ?>

                <?php foreach ($sidebarSubjects as $sidebarSubject): ?>

                    <a href="questions.php?subject=<?= (int) $sidebarSubject['SubjectId'] ?>"
                       class="list-group-item list-group-item-action">

                        <i class="bi bi-book me-2 text-primary"></i>

                        <?= htmlspecialchars($sidebarSubject['SubjectName']) ?>

                    </a>

                <?php endforeach; ?>

            </div>

        </div>

    </div>

    <div class="card bg-primary text-white">

        <div class="card-body">

            <h6 class="fw-bold">Bạn cần hỗ trợ?</h6>

            <p class="small">
                Đặt câu hỏi để nhận lời giải từ cộng đồng.
            </p>

            <a href="ask.php" class="btn btn-light btn-sm w-100">
                Đặt câu hỏi ngay
            </a>

        </div>

    </div>

</aside>