<?php
// Kiểm tra kết nối Gemini API

$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) {
            continue;
        }
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        putenv("$name=$value");
        $_ENV[$name] = $value;
    }
}

$apiKey = getenv('GEMINI_API_KEY');

if (!$apiKey) {
    die("Lỗi: Chưa cấu hình GEMINI_API_KEY");
}

$model = getenv('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite';

$url = "https://generativelanguage.googleapis.com/v1beta/models/"
     . $model . ":generateContent";

$data = [
    "contents" => [
        [
            "parts" => [
                ["text" => "Xin chào! Hãy giới thiệu ngắn gọn về bạn."]
            ]
        ]
    ]
];

$start = microtime(true);

$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "x-goog-api-key: " . $apiKey
    ],
    CURLOPT_POSTFIELDS => json_encode($data),
    CURLOPT_TIMEOUT => 30
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

$time = round((microtime(true) - $start) * 1000, 2);

curl_close($ch);

echo "<h2>Kết quả kiểm tra Gemini API</h2>";
echo "<p>HTTP Status: $httpCode</p>";
echo "<p>Thời gian phản hồi: {$time} ms</p>";

if ($error) {
    echo "<p>Lỗi kết nối: " . htmlspecialchars($error) . "</p>";
} else {
    $result = json_decode($response, true);

    if ($httpCode == 200) {
        $answer = $result['candidates'][0]['content']['parts'][0]['text']
                  ?? 'Không có nội dung trả lời';

        echo "<p>Kết nối thành công!</p>";
        echo "<p>Gemini trả lời:</p>";
        echo "<pre>" . htmlspecialchars($answer) . "</pre>";
    } else {
        echo "<p>Yêu cầu thất bại.</p>";
        echo "<pre>" . htmlspecialchars($response) . "</pre>";
    }
}