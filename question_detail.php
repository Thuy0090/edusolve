
<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = 'Chi tiết câu hỏi - EduSolve';

$id = (int) ($_GET['id'] ?? 0);
$user = currentUser();

$question = null;
$answers = [];
$error = '';
$answerContent = '';

try {

    $pdo = getDbConnection();

    // Lấy thông tin câu hỏi
    $stmt = $pdo->prepare(
        "SELECT q.*, s.SubjectName, u.FullName
         FROM dbo.Questions q
         JOIN dbo.Subjects s ON q.SubjectId = s.SubjectId
         JOIN dbo.Users u ON q.UserId = u.UserId
         WHERE q.QuestionId = ?
         AND q.Status <> 'Hidden'"
    );

    $stmt->execute([$id]);
    $question = $stmt->fetch(PDO::FETCH_ASSOC);

    // Xử lý gửi câu trả lời
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        requireLogin('login.php');

        $answerContent = trim((string) ($_POST['answer'] ?? ''));

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {

            $error = 'Phiên gửi biểu mẫu không hợp lệ.';

        } elseif (!$question || $question['Status'] !== 'Open') {

            $error = 'Câu hỏi không còn mở để trả lời.';

        } elseif ($answerContent === '') {

            $error = 'Vui lòng nhập nội dung câu trả lời.';

        } else {

            $stmt = $pdo->prepare(
                "INSERT INTO dbo.Answers
                    (QuestionId, UserId, Content,
                     IsAccepted, IsAIGenerated, Status, CreatedAt)
                 SELECT ?, ?, ?, 0, 0, 'Active', SYSDATETIME()
                 WHERE EXISTS (
                     SELECT 1 FROM dbo.Questions
                     WHERE QuestionId = ? AND Status = 'Open'
                 )"
            );

            $stmt->execute([
                $id,
                $user['id'],
                $answerContent,
                $id
            ]);

            if ($stmt->rowCount() > 0) {
                header('Location: question_detail.php?id=' . $id);
                exit;
            }

            $error = 'Không thể gửi lời giải cho câu hỏi này.';
        }
    }

    // Lấy danh sách câu trả lời
    if ($question) {

        $stmt = $pdo->prepare(
            "SELECT a.*, u.FullName
             FROM dbo.Answers a
             JOIN dbo.Users u ON a.UserId = u.UserId
             WHERE a.QuestionId = ?
             AND a.Status = 'Active'
             ORDER BY a.IsAccepted DESC, a.CreatedAt ASC"
        );

        $stmt->execute([$id]);
        $answers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    }

} catch (Throwable $e) {

    error_log($e->getMessage());
    $error = 'Không thể xử lý yêu cầu. Vui lòng thử lại.';

}

require_once __DIR__ . '/includes/header.php';
?>

<main class="container py-4">
    <div class="row">

        <?php require __DIR__ . '/includes/sidebar.php'; ?>

        <section class="col-lg-9 col-md-8">

            <a href="questions.php"
               class="text-decoration-none d-inline-block mb-3">

                <i class="bi bi-arrow-left"></i>
                Quay lại danh sách câu hỏi

            </a>

            <?php if ($error): ?>

                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>

            <?php if (!$question): ?>

                <div class="alert alert-warning">
                    Không tìm thấy câu hỏi.
                </div>

            <?php else: ?>

                <div class="card shadow-sm mb-4">
                    <div class="card-body p-4">

                        <span class="badge bg-primary">
                            <?= htmlspecialchars($question['SubjectName']) ?>
                        </span>

                        <?php if ($question['Status'] === 'Solved'): ?>

                            <span class="badge bg-success">
                                Đã giải quyết
                            </span>

                        <?php else: ?>

                            <span class="badge bg-warning text-dark">
                                <?= $question['Status'] === 'Open'
                                    ? 'Đang mở'
                                    : htmlspecialchars($question['Status']) ?>
                            </span>

                        <?php endif; ?>

                        <h2 class="fw-bold mt-3">
                            <?= htmlspecialchars($question['Title']) ?>
                        </h2>

                        <div class="text-muted small mb-3">

                            <i class="bi bi-person-circle"></i>

                            <?= htmlspecialchars($question['FullName']) ?>

                            |

                            <?= htmlspecialchars((string) $question['CreatedAt']) ?>

                        </div>

                        <hr>

                        <div class="fs-5">
                            <?= nl2br(htmlspecialchars($question['Content'])) ?>
                        </div>

                    </div>
                </div>

                <h4 class="fw-bold mb-3">
                    <?= count($answers) ?> câu trả lời
                </h4>

                <?php if (empty($answers)): ?>

                    <div class="alert alert-info">
                        Chưa có câu trả lời.
                    </div>

                <?php endif; ?>

                <?php foreach ($answers as $answer): ?>

                    <div class="card shadow-sm mb-3">

                        <div class="card-body p-4">

                            <div class="fw-bold mb-3">

                                <i class="bi bi-person-circle text-primary"></i>

                                <?= htmlspecialchars($answer['FullName']) ?>

                                <?php if ($answer['IsAccepted']): ?>

                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle"></i>
                                        Lời giải được chấp nhận
                                    </span>

                                <?php endif; ?>

                                <?php if ($answer['IsAIGenerated']): ?>

                                    <span class="badge bg-info text-dark">
                                        AI
                                    </span>

                                <?php endif; ?>

                            </div>

                            <p>
                                <?= nl2br(htmlspecialchars($answer['Content'])) ?>
                            </p>

                            <small class="text-muted">
                                <?= htmlspecialchars((string) $answer['CreatedAt']) ?>
                            </small>

                        </div>

                    </div>

                <?php endforeach; ?>

                <?php if ($question['Status'] !== 'Open'): ?>

                    <div class="alert alert-secondary">
                        Câu hỏi hiện không mở để nhận lời giải mới.
                    </div>

                <?php elseif (isLoggedIn()): ?>

                    <div class="card shadow-sm mt-4">

                        <div class="card-body p-4">

                            <h4 class="fw-bold mb-3">
                                Câu trả lời của bạn
                            </h4>

                            <form method="POST"
                                  action="question_detail.php?id=<?= $id ?>">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= htmlspecialchars(csrfToken()) ?>">

                                <textarea name="answer"
                                          class="form-control mb-3"
                                          rows="6"
                                          placeholder="Nhập lời giải của bạn..."
                                          required><?= htmlspecialchars($answerContent) ?></textarea>

                                <button type="submit"
                                        class="btn btn-primary">

                                    <i class="bi bi-send"></i>
                                    Gửi câu trả lời

                                </button>

                            </form>

                        </div>

                    </div>

                <?php else: ?>

                    <div class="alert alert-info">

                        Bạn cần đăng nhập để gửi câu trả lời.

                        <a href="login.php" class="alert-link">
                            Đăng nhập ngay
                        </a>

                    </div>

                <?php endif; ?>

            <?php endif; ?>

        </section>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
