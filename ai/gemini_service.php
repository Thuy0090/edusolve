<?php
// ai/gemini_service.php
// Khung dịch vụ gọi Gemini API phía server cho CN22 (gợi ý hướng giải) và CN23 (đánh giá lời giải)

class GeminiService
{
    private array $config;

    public function __construct(?array $config = null)
    {
        if ($config !== null) {
            $this->config = $config;
            return;
        }

        $configPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'ai.php';
        $loaded = is_file($configPath) ? require $configPath : [];
        $this->config = is_array($loaded) ? $loaded : [];
    }

    /**
     * CN22: Gợi ý hướng giải cho câu hỏi/bài tập
     */
    public function suggestHint(string $questionContent, string $subject = ''): array
    {
        $prompt = "Bạn là trợ giảng học tập của EduSolve. Hãy gợi ý hướng giải cho câu hỏi sau.\n"
            . "Yêu cầu bắt buộc:\n"
            . "- Trình bày rõ ràng bằng tiếng Việt theo 3 mục: 1) Kiến thức/khái niệm cốt lõi, 2) Các bước định hướng cách giải, 3) Lưu ý tránh sai sót.\n"
            . "- Không đưa thẳng đáp án hoàn chỉnh trọn gói để người học tự tư duy.\n"
            . ($subject !== '' ? "Môn học: {$subject}\n" : '')
            . "Nội dung câu hỏi:\n{$questionContent}";

        return $this->callGeminiWithGuard($prompt, 'hint');
    }

    /**
     * CN23: Đánh giá lời giải của người học
     */
    public function evaluateSolution(string $questionContent, string $userSolution, string $subject = ''): array
    {
        $prompt = "Bạn là trợ giảng học tập của EduSolve. Hãy đánh giá lời giải của người học cho câu hỏi bên dưới.\n"
            . "Yêu cầu bắt buộc:\n"
            . "- Trình bày bằng tiếng Việt theo 4 mục: 1) Nhận xét chung, 2) Điểm làm tốt, 3) Lỗi sai hoặc điểm thiếu sót, 4) Hướng dẫn cách sửa/cải thiện.\n"
            . "- Văn phong khách quan, xây dựng, dễ hiểu.\n"
            . ($subject !== '' ? "Môn học: {$subject}\n" : '')
            . "Câu hỏi:\n{$questionContent}\n\n"
            . "Lời giải của người học:\n{$userSolution}";

        return $this->callGeminiWithGuard($prompt, 'evaluate');
    }

    /**
     * Kiểm tra khóa, kiểm soát tần suất gọi (Free Tier) và thực thi gọi API kèm fallback an toàn
     */
    private function callGeminiWithGuard(string $prompt, string $action): array
    {
        $apiKey    = trim((string)($this->config['api_key'] ?? ''));
        $model     = trim((string)($this->config['model'] ?? 'gemini-3.5-flash-lite'));
        $baseUrl   = rtrim((string)($this->config['api_base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta/models'), '/');
        $timeout   = max(5, (int)($this->config['timeout_seconds'] ?? 25));
$fallbacks = $this->config['fallback_messages'] ?? [];

        if ($apiKey === '') {
            return [
                'success'     => false,
                'fallback'    => true,
                'action'      => $action,
                'http_status' => 503,
                'error_code'  => 'MISSING_API_KEY',
                'message'     => $fallbacks['missing_key'] ?? 'Dịch vụ AI chưa được cấu hình trên máy chủ.',
                'data'        => null,
            ];
        }

        $rateCheck = $this->checkRateLimit();
        if (!$rateCheck['allowed']) {
            return [
                'success'     => false,
                'fallback'    => true,
                'action'      => $action,
                'http_status' => 429,
                'error_code'  => 'LOCAL_RATE_LIMIT',
                'message'     => $fallbacks['rate_limit'] ?? 'Bạn thao tác quá nhanh, vui lòng thử lại sau vài giây.',
                'data'        => null,
            ];
        }

        $url = "{$baseUrl}/{$model}:generateContent";
        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
        ];

        $ch = curl_init($url);
        if ($ch === false) {
            return [
                'success'     => false,
                'fallback'    => true,
                'action'      => $action,
                'http_status' => 500,
                'error_code'  => 'CURL_INIT_FAILED',
                'message'     => $fallbacks['api_error'] ?? 'Không thể khởi tạo kết nối tới dịch vụ AI.',
                'data'        => null,
            ];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);

        $rawResponse = curl_exec($ch);
        $curlErrno   = curl_errno($ch);
        $curlError   = curl_error($ch);
        $httpStatus  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlErrno !== 0 || $rawResponse === false) {
            error_log("[EduSolve AI] cURL error ({$curlErrno}): {$curlError}");
            return [
                'success'     => false,
                'fallback'    => true,
                'action'      => $action,
                'http_status' => $httpStatus ?: 502,
                'error_code'  => 'CURL_ERROR',
                'message'     => $fallbacks['api_error'] ?? 'Lỗi kết nối mạng khi gọi dịch vụ AI.',
                'data'        => null,
            ];
        }

        if ($httpStatus === 429) {
error_log("[EduSolve AI] Quota exceeded (HTTP 429) on action={$action}");
            return [
                'success'     => false,
                'fallback'    => true,
                'action'      => $action,
                'http_status' => 429,
                'error_code'  => 'QUOTA_EXCEEDED',
                'message'     => $fallbacks['quota_429'] ?? 'Dịch vụ AI đã chạm hạn mức miễn phí tạm thời.',
                'data'        => null,
            ];
        }

        $decoded = json_decode((string)$rawResponse, true);
        if ($httpStatus < 200 || $httpStatus >= 300 || !is_array($decoded)) {
            $apiErrMsg = is_array($decoded) ? ($decoded['error']['message'] ?? 'Unknown API error') : 'Invalid JSON response';
            error_log("[EduSolve AI] HTTP {$httpStatus} on action={$action}: {$apiErrMsg}");
            return [
                'success'     => false,
                'fallback'    => true,
                'action'      => $action,
                'http_status' => $httpStatus ?: 500,
                'error_code'  => 'GEMINI_API_ERROR',
                'message'     => $fallbacks['api_error'] ?? 'Dịch vụ AI hiện gặp sự cố phản hồi.',
                'data'        => null,
            ];
        }

        $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $text = trim((string)$text);

        if ($text === '') {
            return [
                'success'     => false,
                'fallback'    => true,
                'action'      => $action,
                'http_status' => 200,
                'error_code'  => 'EMPTY_RESPONSE',
                'message'     => $fallbacks['api_error'] ?? 'AI chưa trả về nội dung phù hợp, vui lòng thử lại.',
                'data'        => null,
            ];
        }

        return [
            'success'     => true,
            'fallback'    => false,
            'action'      => $action,
            'http_status' => $httpStatus,
            'error_code'  => null,
            'message'     => 'OK',
            'data'        => $text,
        ];
    }

    /**
     * Kiểm soát tần suất gọi theo session để giảm nguy cơ chạm ngưỡng Free Tier
     */
    private function checkRateLimit(): array
    {
        $rl = $this->config['rate_limit'] ?? [];
        if (empty($rl['enabled'])) {
            return ['allowed' => true];
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $now          = time();
        $minInterval  = max(0, (int)($rl['min_interval_sec'] ?? 4));
        $maxPerMinute = max(1, (int)($rl['max_per_minute'] ?? 12));

        $lastCall = (int)($_SESSION['edusolve_ai_last_call'] ?? 0);
        if ($minInterval > 0 && $lastCall > 0 && ($now - $lastCall) < $minInterval) {
            return ['allowed' => false];
        }

        $history = $_SESSION['edusolve_ai_calls'] ?? [];
if (!is_array($history)) {
            $history = [];
        }
        $history = array_values(array_filter($history, static fn($ts) => is_int($ts) && ($now - $ts) < 60));

        if (count($history) >= $maxPerMinute) {
            $_SESSION['edusolve_ai_calls'] = $history;
            return ['allowed' => false];
        }

        $history[] = $now;
        $_SESSION['edusolve_ai_calls']     = $history;
        $_SESSION['edusolve_ai_last_call'] = $now;

        return ['allowed' => true];
    }
}
