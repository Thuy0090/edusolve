
<?php
$pageTitle = 'Môn học - EduSolve';

require_once __DIR__ . '/config/database.php';

$subjects = [];
$error = '';

try {
    $pdo = getDbConnection();

    $sql = "SELECT
                s.SubjectId,
                s.SubjectName,
                s.Description,
                COUNT(q.QuestionId) AS QuestionCount
            FROM dbo.Subjects s
            LEFT JOIN dbo.Questions q
                ON s.SubjectId = q.SubjectId
                AND q.Status <> 'Hidden'
            GROUP BY
                s.SubjectId,
                s.SubjectName,
                s.Description
            ORDER BY s.SubjectId";

    $subjects = $pdo->query($sql)
                    ->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Không thể tải danh sách môn học.';
}

$icons = [
    'Toán học' => 'bi-calculator',
    'Tin học' => 'bi-laptop',
    'Tiếng Anh' => 'bi-translate'
];

$colors = [
    'Toán học' => 'primary',
    'Tin học' => 'success',
    'Tiếng Anh' => 'warning'
];

require_once __DIR__ . '/includes/header.php';
?>

<main class="container py-4">

    <div class="row">

        <?php require __DIR__ . '/includes/sidebar.php'; ?>

        <section class="col-lg-9 col-md-8">

            <h2 class="fw-bold">Danh mục môn học</h2>

            <p class="text-muted mb-4">
                Khám phá câu hỏi và kiến thức theo từng môn học.
            </p>

            <?php if ($error): ?>

                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>

            <?php if (empty($subjects) && !$error): ?>

                <div class="alert alert-info">
                    Chưa có môn học nào.
                </div>

            <?php endif; ?>

            <div class="row g-4">

                <?php foreach ($subjects as $subject): ?>

                    <?php
                    $icon = $icons[$subject['SubjectName']] ?? 'bi-book';
                    $color = $colors[$subject['SubjectName']] ?? 'primary';
                    ?>

                    <div class="col-lg-4 col-sm-6">

                        <div class="card shadow-sm h-100">

                            <div class="card-body p-4 text-center d-flex flex-column">

                                <div class="mb-3">

                                    <i class="bi <?= $icon ?> fs-1 text-<?= $color ?>"></i>

                                </div>

                                <h5 class="fw-bold">

                                    <?= htmlspecialchars($subject['SubjectName']) ?>

                                </h5>

                                <p class="text-muted">

                                    <?= htmlspecialchars(
                                        $subject['Description']
                                        ?? 'Khám phá kiến thức và câu hỏi của môn học.'
                                    ) ?>

                                </p>

                                <p class="text-muted small">

                                    <i class="bi bi-chat-dots"></i>

                                    <?= (int) $subject['QuestionCount'] ?>
                                    câu hỏi

                                </p>

                                <a href="questions.php?subject=<?= (int) $subject['SubjectId'] ?>"
                                   class="btn btn-outline-primary mt-auto">

                                    Xem câu hỏi
                                    <i class="bi bi-arrow-right"></i>

                                </a>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

    </div>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
