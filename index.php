<?php
$pageTitle = 'Trang chủ - EduSolve';

require_once __DIR__ . '/config/database.php';

$questions = [];
$subjects = [];
$error = '';

try {
    $pdo = getDbConnection();

    // Lấy danh sách môn học
    $subjects = $pdo->query(
        "SELECT SubjectId, SubjectName
         FROM dbo.Subjects
         ORDER BY SubjectId"
    )->fetchAll(PDO::FETCH_ASSOC);

    // Lấy 5 câu hỏi mới nhất
    $questions = $pdo->query(
        "SELECT TOP 5
            q.QuestionId,
            q.Title,
            q.Content,
            q.CreatedAt,
            s.SubjectName,
            u.FullName,
            (SELECT COUNT(*)
             FROM dbo.Answers a
             WHERE a.QuestionId = q.QuestionId
             AND a.Status = 'Active'
            ) AS AnswerCount
         FROM dbo.Questions q
         INNER JOIN dbo.Subjects s
            ON q.SubjectId = s.SubjectId
         INNER JOIN dbo.Users u
            ON q.UserId = u.UserId
         WHERE q.Status <> 'Hidden'
         ORDER BY q.CreatedAt DESC"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Không thể tải dữ liệu trang chủ.';
}

$icons = [
    'Toán học' => 'bi-calculator',
    'Tin học' => 'bi-laptop',
    'Tiếng Anh' => 'bi-translate'
];

require_once __DIR__ . '/includes/header.php';
?>

<main class="container py-4">
    <div class="row">

        <?php require __DIR__ . '/includes/sidebar.php'; ?>

        <section class="col-lg-9 col-md-8">

            <!-- Banner chào mừng -->
            <div class="bg-primary text-white rounded-4 p-4 p-lg-5 mb-4">

                <h1 class="fw-bold">
                    Chào mừng đến với EduSolve!
                </h1>

                <p class="mb-4">
                    Nền tảng hỏi đáp học tập, chia sẻ kiến thức
                    và cùng nhau phát triển.
                </p>

                <div class="d-flex flex-wrap gap-2">

                    <a href="ask.php" class="btn btn-light">
                        <i class="bi bi-plus-circle"></i>
                        Đặt câu hỏi
                    </a>

                    <a href="questions.php"
                       class="btn btn-outline-light">
                        Khám phá câu hỏi
                    </a>

                    <a href="levels.php"
                       class="btn btn-outline-light">
                        <i class="bi bi-bar-chart-steps"></i>
                        Cấp độ & Tiến độ
                    </a>

                    <a href="leaderboard.php"
                       class="btn btn-outline-light">
                        <i class="bi bi-trophy"></i>
                        Bảng xếp hạng
                    </a>

                </div>

            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Danh sách môn học -->
            <h4 class="fw-bold mb-3">Khám phá môn học</h4>

            <div class="row g-3 mb-4">

                <?php foreach ($subjects as $subject): ?>

                    <div class="col-lg-4 col-sm-6">

                        <a href="questions.php?subject=<?= (int) $subject['SubjectId'] ?>"
                           class="text-decoration-none">

                            <div class="card shadow-sm h-100 text-center">

                                <div class="card-body p-4">

                                    <i class="bi <?= $icons[$subject['SubjectName']] ?? 'bi-book' ?> fs-1 text-primary"></i>

                                    <h5 class="mt-3 text-dark">
                                        <?= htmlspecialchars($subject['SubjectName']) ?>
                                    </h5>

                                </div>

                            </div>

                        </a>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- Câu hỏi mới nhất -->
            <div class="d-flex justify-content-between align-items-center mb-3">

                <h4 class="fw-bold mb-0">
                    Câu hỏi mới nhất
                </h4>

                <a href="questions.php"
                   class="text-decoration-none">
                    Xem tất cả
                    <i class="bi bi-arrow-right"></i>
                </a>

            </div>

            <?php if (empty($questions) && !$error): ?>

                <div class="alert alert-info">
                    Chưa có câu hỏi nào.
                </div>

            <?php endif; ?>

            <?php foreach ($questions as $question): ?>

                <div class="card question-card shadow-sm mb-3">

                    <div class="card-body">

                        <span class="badge bg-primary">
                            <?= htmlspecialchars($question['SubjectName']) ?>
                        </span>

                        <h5 class="mt-3">

                            <a href="question_detail.php?id=<?= (int) $question['QuestionId'] ?>"
                               class="question-title">

                                <?= htmlspecialchars($question['Title']) ?>

                            </a>

                        </h5>

                        <p class="text-muted">

                            <?= htmlspecialchars(
                                mb_strimwidth(
                                    $question['Content'],
                                    0,
                                    200,
                                    '...',
                                    'UTF-8'
                                )
                            ) ?>

                        </p>

                        <div class="d-flex flex-wrap gap-3 small text-muted">

                            <span>
                                <i class="bi bi-person-circle"></i>
                                <?= htmlspecialchars($question['FullName']) ?>
                            </span>

                            <span>
                                <i class="bi bi-chat-dots"></i>
                                <?= (int) $question['AnswerCount'] ?>
                                câu trả lời
                            </span>

                            <span>
                                <i class="bi bi-clock"></i>
                                <?= htmlspecialchars(
                                    date(
                                        'd/m/Y H:i',
                                        strtotime($question['CreatedAt'])
                                    )
                                ) ?>
                            </span>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </section>

    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>