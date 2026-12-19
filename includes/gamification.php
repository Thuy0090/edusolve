<?php
function getLevelByPosts(PDO $conn, int $totalPosts): array {
    $stmt = $conn->prepare("
        SELECT TOP 1 * FROM levels
        WHERE min_posts <= :posts
        ORDER BY min_posts DESC
    ");
    $stmt->execute([':posts' => $totalPosts]);
    return $stmt->fetch() ?: ['level_number' => 1, 'title' => 'Tân binh', 'min_posts' => 0, 'badge_color' => '#94a3b8'];
}

function addSolvedPost(PDO $conn, int $userId, int $postsAdded = 1, string $reason = 'Hoàn thành lời giải được chấp nhận'): array {
    $stmt = $conn->prepare("SELECT * FROM user_levels WHERE user_id = :uid");
    $stmt->execute([':uid' => $userId]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['success' => false, 'message' => 'Không tìm thấy người dùng.'];
    }

    $oldLevel = (int)$user['current_level'];
    $newTotalPosts = (int)$user['total_posts'] + $postsAdded;

    $newLevelInfo = getLevelByPosts($conn, $newTotalPosts);
    $newLevel = (int)$newLevelInfo['level_number'];

    $update = $conn->prepare("
        UPDATE user_levels
        SET total_posts = :posts, current_level = :lvl, updated_at = GETDATE()
        WHERE user_id = :uid
    ");
    $update->execute([
        ':posts' => $newTotalPosts,
        ':lvl'   => $newLevel,
        ':uid'   => $userId
    ]);

    $insertHistory = $conn->prepare("
        INSERT INTO level_history (user_id, old_level, new_level, posts_added, reason)
        VALUES (:uid, :old_lvl, :new_lvl, :added, :reason)
    ");
    $insertHistory->execute([
        ':uid'     => $userId,
        ':old_lvl' => $oldLevel,
        ':new_lvl' => $newLevel,
        ':added'   => $postsAdded,
        ':reason'  => $reason
    ]);

    return [
        'success'     => true,
        'leveled_up'  => $newLevel > $oldLevel,
        'old_level'   => $oldLevel,
        'new_level'   => $newLevel,
        'new_title'   => $newLevelInfo['title'],
        'total_posts' => $newTotalPosts
    ];
}
?>