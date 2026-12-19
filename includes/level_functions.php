<?php
/**
 * includes/level_functions.php
 * Bộ hàm khung xử lý nghiệp vụ Gamification (10 cấp độ) cho EduSolve
 * Tuân thủ quy định nghiệp vụ:
 *  - Mỗi lời giải hợp lệ được chấp nhận = +1 bài giải thành công.
 *  - Người dùng không được tự chấp nhận lời giải của chính mình.
 *  - Nội dung do AI tạo ra không được tính thành tích.
 */

/**
 * 1. Lấy thông tin cấp độ tương ứng với tổng số bài giải thành công
 * @param PDO $conn
 * @param int $totalPosts
 * @return array|null
 */
function getLevelByPosts(PDO $conn, int $totalPosts): ?array
{
    $stmt = $conn->prepare("
        SELECT TOP 1 *
        FROM levels
        WHERE min_posts <= :posts
        ORDER BY min_posts DESC
    ");
    $stmt->execute([':posts' => $totalPosts]);
    $level = $stmt->fetch(PDO::FETCH_ASSOC);

    return $level ?: null;
}

/**
 * 2. Lấy thông tin cấp độ kế tiếp và tính số bài còn thiếu
 * @param PDO $conn
 * @param int $currentLevel
 * @param int $totalPosts
 * @return array
 */
function getNextLevelProgress(PDO $conn, int $currentLevel, int $totalPosts): array
{
    $stmt = $conn->prepare("
        SELECT TOP 1 *
        FROM levels
        WHERE level_number > :lvl
        ORDER BY level_number ASC
    ");
    $stmt->execute([':lvl' => $currentLevel]);
    $nextLevel = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$nextLevel) {
        return [
            'is_max_level' => true,
            'next_level'   => null,
            'posts_needed' => 0,
            'percent'      => 100
        ];
    }

    $postsNeeded = max(0, (int)$nextLevel['min_posts'] - $totalPosts);
    return [
        'is_max_level' => false,
        'next_level'   => $nextLevel,
        'posts_needed' => $postsNeeded,
        'percent'      => null // Tính chi tiết dựa trên min_posts của cấp hiện tại khi ghép UI
    ];
}

/**
 * 3. Kiểm tra điều kiện nghiệp vụ trước khi cộng bài giải thành công
 * @param int  $askerId       ID người đặt câu hỏi
 * @param int  $answerAuthorId ID tác giả lời giải
 * @param bool $isAiGenerated Có phải nội dung do AI tạo hay không
 * @return array ['valid' => bool, 'message' => string]
 */
function canAwardAcceptedAnswer(int $askerId, int $answerAuthorId, bool $isAiGenerated = false): array
{
    if ($isAiGenerated) {
        return [
            'valid'   => false,
            'message' => 'Nội dung do AI tạo ra không được tính thành tích.'
        ];
    }

    if ($askerId === $answerAuthorId) {
        return [
            'valid'   => false,
            'message' => 'Người dùng không được tự chấp nhận lời giải của chính mình.'
        ];
    }

    return [
        'valid'   => true,
        'message' => 'Hợp lệ.'
    ];
}

/**
 * 4. Cộng bài giải thành công, tự động xét nâng cấp và ghi lịch sử
 * (Chạy sau khi xác nhận canAwardAcceptedAnswer() hợp lệ)
 */
function awardAcceptedAnswer(PDO $conn, int $answerAuthorId, string $reason = 'Lời giải được chấp nhận'): bool
{
    try {
        $conn->beginTransaction();

        // Lấy thông tin hiện tại của người dùng
        $stmtUser = $conn->prepare("
            SELECT current_level, total_posts
            FROM user_levels
            WHERE user_id = :uid
        ");
        $stmtUser->execute([':uid' => $answerAuthorId]);
        $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $conn->rollBack();
            return false;
        }

        $oldLevel  = (int)$user['current_level'];
        $newPosts  = (int)$user['total_posts'] + 1;
        $newLvlRow = getLevelByPosts($conn, $newPosts);
        $newLevel  = $newLvlRow ? (int)$newLvlRow['level_number'] : $oldLevel;

        // Cập nhật tổng số bài và cấp độ mới
        $stmtUpdate = $conn->prepare("
            UPDATE user_levels
            SET total_posts = :posts, current_level = :lvl, updated_at = GETDATE()
            WHERE user_id = :uid
        ");
        $stmtUpdate->execute([
            ':posts' => $newPosts,
            ':lvl'   => $newLevel,
            ':uid'   => $answerAuthorId
        ]);

        // Ghi lịch sử thăng cấp / cộng bài
        $stmtHist = $conn->prepare("
            INSERT INTO level_history (user_id, old_level, new_level, posts_added, reason, created_at)
            VALUES (:uid, :old_lvl, :new_lvl, 1, :reason, GETDATE())
        ");
        $stmtHist->execute([
            ':uid'     => $answerAuthorId,
            ':old_lvl' => $oldLevel,
            ':new_lvl' => $newLevel,
            ':reason'  => $reason
        ]);

        $conn->commit();
        return true;
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        return false;
    }
}