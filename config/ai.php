<?php
// config/ai.php
// Cấu hình trung tâm cho dịch vụ Gemini AI phía server (không lộ API Key ra frontend)

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

/**
 * Đọc biến môi trường từ .env nếu chưa có trong getenv() / $_ENV
 */
function ai_load_env_if_needed(string $envPath): void
{
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        $value = trim($value, "\"'");

        if (getenv($name) === false && !isset($_ENV[$name])) {
            putenv("$name=$value");
            $_ENV[$name] = $value;
        }
    }
}

$projectRoot = dirname(__DIR__);
ai_load_env_if_needed($projectRoot . DIRECTORY_SEPARATOR . '.env');

$apiKey = getenv('GEMINI_API_KEY') ?: ($_ENV['GEMINI_API_KEY'] ?? '');
$model  = getenv('GEMINI_MODEL') ?: ($_ENV['GEMINI_MODEL'] ?? 'gemini-3.5-flash-lite');

return [
    // Khóa API lấy từ môi trường server; rỗng nghĩa là chưa cấu hình hoặc đang chạy fallback
    'api_key'         => trim((string)$apiKey),
    'model'           => trim((string)$model),
    'api_base_url'    => 'https://generativelanguage.googleapis.com/v1beta/models',
    'timeout_seconds' => 25,

    // Hỗ trợ kiểm soát tần suất gọi phía server để giảm nguy cơ chạm hạn mức Free Tier
    'rate_limit' => [
        'enabled'          => true,
        'min_interval_sec' => 4,  // Khoảng cách tối thiểu giữa 2 lần gọi liên tiếp trong cùng session
        'max_per_minute'   => 12, // Giới hạn số lượt gọi tối đa / phút / session
    ],

    // Thông báo fallback thân thiện khi thiếu key, vượt quota (429) hoặc lỗi kết nối AI
    'fallback_messages' => [
        'missing_key' => 'Chức năng hỗ trợ AI tạm thời chưa được cấu hình khóa truy cập trên máy chủ. Bạn hãy thử lại sau hoặc tiếp tục trao đổi trực tiếp trên diễn đàn.',
        'rate_limit'  => 'Hệ thống AI đang giới hạn tần suất yêu cầu để đảm bảo ổn định (hạn mức Free Tier). Bạn vui lòng đợi vài giây rồi thử lại.',
        'quota_429'   => 'Dịch vụ AI hiện đã chạm hạn mức sử dụng miễn phí tạm thời. Vui lòng thử lại sau hoặc tham khảo gợi ý từ cộng đồng.',
        'api_error'   => 'Dịch vụ AI hiện gặp sự cố phản hồi tạm thời. Bạn có thể tự thử phân tích đề bài theo từng bước hoặc thử lại sau.',
    ],
];