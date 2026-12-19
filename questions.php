
<?php
$pageTitle = 'Danh sách câu hỏi - EduSolve';

require_once __DIR__ . '/config/database.php';

$questions = [];
$subjects = [];
$error = '';

$keyword = trim((string) ($_GET['keyword'] ?? ''));
$subjectId = (int) ($_GET['subject'] ?? 0);
$sort = $_GET['sort'] ?? 'newest';

try {
    $pdo = getDbConnection();

    // Lấy danh sách môn học
    $subjects = $pdo->query(
        "SELECT SubjectId, SubjectName
         FROM dbo.Subjects
         ORDER BY SubjectName"
    )->fetchAll(PDO::FETCH_ASSOC);

    // Lấy danh sách câu hỏi
    $sql = "SELECT
                q.QuestionId,
                q.Title,
                q.Content,
                q.CreatedAt,
                q.Status,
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
            WHERE q.Status <> 'Hidden'";

    $params = [];

    // Tìm kiếm theo tiêu đề và nội dung
    if ($keyword !== '') {
        $sql .= " AND (q.Title LIKE ? OR q.Content LIKE ?)";
        $params[] = '%' . $keyword . '%';
        $params[] = '%' . $keyword . '%';
    }

    // Lọc theo môn học
    if ($subjectId > 0) {
        $sql .= " AND q.SubjectId = ?";
        $params[] = $subjectId;
    }

    // Lọc câu hỏi chưa có lời giải hợp lệ
    if ($sort === 'unanswered') {
        $sql .= " AND NOT EXISTS (
                    SELECT 1
                    FROM dbo.Answers a
                    WHERE a.QuestionId = q.QuestionId
                    AND a.Status = 'Active'
                  )";
    }

    // Sắp xếp câu hỏi
    if ($sort === 'popular') {
        $sql .= " ORDER BY AnswerCount DESC, q.CreatedAt DESC";
    } elseif ($sort === 'oldest') {
        $sql .= " ORDER BY q.CreatedAt ASC";
    } else {
        $sql .= " ORDER BY q.CreatedAt DESC";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Không thể tải danh sách câu hỏi.';
}

require_once __DIR__ . '/includes/header.php';
?>

<main class="container py-4">
    <div class="row">

        <?php require __DIR__ . '/includes/sidebar.php'; ?>

        <section class="col-lg-9 col-md-8">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">

                <div>
                    <h2 class="fw-bold">Tất cả câu hỏi</h2>
                    <p class="text-muted mb-0">
                        Khám phá và chia sẻ kiến thức cùng cộng đồng.
                    </p>
                </div>

                <a href="ask.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i>
                    Đặt câu hỏi
                </a>

            </div>

            <!-- Tìm kiếm và bộ lọc -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">

                    <form method="GET" action="questions.php">

                        <div class="row g-3">

                            <div class="col-lg-6">

                                <input type="text"
                                       name="keyword"
                                       class="form-control"
                                       placeholder="Tìm kiếm câu hỏi..."
                                       value="<?= htmlspecialchars($keyword) ?>">

                            </div>

                            <div class="col-lg-3">

                                <select name="subject" class="form-select">

                                    <option value="0">
                                        Tất cả môn học
                                    </option>

                                    <?php foreach ($subjects as $subject): ?>

                                        <option
                                            value="<?= (int) $subject['SubjectId'] ?>"
                                            <?= $subjectId === (int) $subject['SubjectId'] ? 'selected' : '' ?>>

                                            <?= htmlspecialchars($subject['SubjectName']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="col-lg-3">

                                <select name="sort" class="form-select">

                                    <option value="newest"
                                        <?= $sort === 'newest' ? 'selected' : '' ?>>
                                        Mới nhất
                                    </option>

                                    <option value="oldest"
                                        <?= $sort === 'oldest' ? 'selected' : '' ?>>
                                        Cũ nhất
                                    </option>

                                    <option value="popular"
                                        <?= $sort === 'popular' ? 'selected' : '' ?>>
                                        Nhiều câu trả lời
                                    </option>

                                    <option value="unanswered"
                                        <?= $sort === 'unanswered' ? 'selected' : '' ?>>
                                        Chưa trả lời
                                    </option>

                                </select>

                            </div>

                            <div class="col-12">

                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search"></i>
                                    Tìm kiếm
                                </button>

                                <a href="questions.php"
                                   class="btn btn-outline-secondary">
                                    Đặt lại
                                </a>

                            </div>

                        </div>

                    </form>

                </div>
            </div>

            <?php if ($error): ?>

                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php else: ?>

                <p class="text-muted">
                    Tìm thấy <?= count($questions) ?> câu hỏi
                </p>

                <?php if (empty($questions)): ?>

                    <div class="alert alert-info">
                        Không tìm thấy câu hỏi phù hợp.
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
                                        250,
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

            <?php endif; ?>

        </section>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
