<?php
// api/ai_assist.php
header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__) . '/includes/gemini_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Phương thức không được hỗ trợ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$action = trim((string) ($input['action'] ?? ''));
$subject = trim((string) ($input['subject'] ?? ''));
$questionContent = trim((string) ($input['question_content'] ?? ''));
$userSolution = trim((string) ($input['user_solution'] ?? ''));

if ($questionContent === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Thiếu nội dung câu hỏi.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'hint') {
    $res = getAiHint($subject, $questionContent);
} elseif ($action === 'evaluate') {
    if ($userSolution === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Vui lòng nhập lời giải trước khi đánh giá.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $res = evaluateUserSolution($subject, $questionContent, $userSolution);
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Hành động không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!$res['ok']) {
    http_response_code($res['http_code'] >= 400 ? $res['http_code'] : 500);
    echo json_encode(['success' => false, 'error' => $res['error']], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'success' => true,
    'action' => $action,
    'result' => $res['data']
], JSON_UNESCAPED_UNICODE);