<?php
/**
 * includes/level_functions.php
 * Bộ hàm dùng chung xử lý nghiệp vụ Gamification (10 cấp độ) cho EduSolve
 * Tuân thủ quy định nghiệp vụ:
 *  - Mỗi lời giải hợp lệ được chấp nhận = +1 bài giải thành công.
 *  - Người dùng không được tự chấp nhận lời giải của chính mình.
 *  - Nội dung do AI tạo ra không được tính thành tích.
 */

/**
 * 0. Ánh xạ màu badge theo LevelNumber (dùng chung cho giao diện)
 */
function getLevelBadgeColor(int $levelNumber): string
{
    return match (true) {
        $levelNumber === 1 => '#94a3b8',
        $levelNumber === 2 => '#64748b',
        $levelNumber <= 4  => '#16a34a',
        $levelNumber <= 6  => '#2563eb',
        $levelNumber <= 8  => '#7c3aed',
        default            => '#d97706',
    };
}

/**
 * 1. Lấy thông tin cấp độ tương ứng với tổng số bài giải thành công
 */
function getLevelByPosts(PDO $conn, int $totalSolved): array
{
    $stmt = $conn->prepare("
        SELECT TOP 1 LevelId, LevelNumber, Title, RequiredSolvedCount
        FROM Levels
        WHERE RequiredSolvedCount <= :solved
        ORDER BY RequiredSolvedCount DESC
    ");
    $stmt->execute([':solved' => $totalSolved]);
    $level = $stmt->fetch(PDO::FETCH_ASSOC);

    return $level ?: [
        'LevelId'             => 1,
        'LevelNumber'         => 1,
        'Title'               => 'Tân thủ',
        'RequiredSolvedCount' => 0,
    ];
}

/**
 * 2. Lấy thông tin cấp độ kế tiếp và tính số bài còn thiếu
 */
function getNextLevelProgress(PDO $conn, int $currentLevelNumber, int $totalSolved): array
{
    $stmt = $conn->prepare("
        SELECT TOP 1 LevelId, LevelNumber, Title, RequiredSolvedCount
        FROM Levels
        WHERE LevelNumber > :lvl
        ORDER BY LevelNumber ASC
    ");
    $stmt->execute([':lvl' => $currentLevelNumber]);
    $nextLevel = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$nextLevel) {
        return [
            'is_max_level' => true,
            'next_level'   => null,
            'posts_needed' => 0,
            'percent'      => 100
        ];
    }

    $postsNeeded = max(0, (int)$nextLevel['RequiredSolvedCount'] - $totalSolved);
    return [
        'is_max_level' => false,
        'next_level'   => $nextLevel,
        'posts_needed' => $postsNeeded,
        'percent'      => null
    ];
}

/**
 * 3. Kiểm tra điều kiện nghiệp vụ trước khi cộng bài giải thành công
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
 * 4. Cộng bài giải thành công (mặc định +1 bài), tự động xét nâng cấp và ghi lịch sử
 *    Có dùng transaction để đảm bảo an toàn dữ liệu.
 */
function addSolvedPost(
    PDO $conn,
    int $userId,
    int $postsAdded = 1,
    string $reason = 'Hoàn thành lời giải được chấp nhận'
): array {
    try {
        $conn->beginTransaction();

        $stmt = $conn->prepare("
            SELECT UserId, CurrentLevelId, SolvedCount
            FROM Users
            WHERE UserId = :uid
        ");
        $stmt->execute([':uid' => $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Không tìm thấy người dùng.'];
        }

        $oldLevelId     = (int)$user['CurrentLevelId'];
        $newSolvedCount = (int)$user['SolvedCount'] + $postsAdded;

        $newLevelInfo = getLevelByPosts($conn, $newSolvedCount);
        $newLevelId   = (int)$newLevelInfo['LevelId'];

        $update = $conn->prepare("
            UPDATE Users
            SET SolvedCount = :solved, CurrentLevelId = :lvlId
            WHERE UserId = :uid
        ");
        $update->execute([
            ':solved' => $newSolvedCount,
            ':lvlId'  => $newLevelId,
            ':uid'    => $userId,
        ]);

        $insertHistory = $conn->prepare("
            INSERT INTO LevelHistory (UserId, OldLevelId, NewLevelId, SolvedCountAtChange, Reason, ChangedAt)
            VALUES (:uid, :oldLvlId, :newLvlId, :solvedAtChange, :reason, SYSDATETIME())
        ");
        $insertHistory->execute([
            ':uid'            => $userId,
            ':oldLvlId'       => $oldLevelId,
            ':newLvlId'       => $newLevelId,
            ':solvedAtChange' => $newSolvedCount,
            ':reason'         => $reason,
        ]);

        $conn->commit();

        return [
            'success'      => true,
            'leveled_up'   => $newLevelId > $oldLevelId,
            'old_level_id' => $oldLevelId,
            'new_level_id' => $newLevelId,
            'new_level'    => (int)$newLevelInfo['LevelNumber'],
            'new_title'    => $newLevelInfo['Title'],
            'total_posts'  => $newSolvedCount,
        ];
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        return ['success' => false, 'message' => 'Lỗi khi cập nhật cấp độ: ' . $e->getMessage()];
    }
}

/**
 * 5. Hàm bọc giữ tương thích nếu code khác gọi awardAcceptedAnswer()
 */
function awardAcceptedAnswer(PDO $conn, int $answerAuthorId, string $reason = 'Lời giải được chấp nhận'): bool
{
    $result = addSolvedPost($conn, $answerAuthorId, 1, $reason);
    return (bool)($result['success'] ?? false);
}