<?php
// test_ai_flow.php - Trang kiểm thử nhanh luồng CN22 (Gợi ý) và CN23 (Đánh giá)
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Test AI Flow - EduSolve (CN22 & CN23)</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 820px; margin: 30px auto; padding: 0 16px; line-height: 1.5; }
    label { display: block; font-weight: bold; margin-top: 12px; }
    input, textarea { width: 100%; box-sizing: border-box; padding: 8px; margin-top: 4px; }
    .actions { margin-top: 14px; display: flex; gap: 10px; }
    button { padding: 10px 16px; cursor: pointer; font-weight: bold; }
    #output { margin-top: 20px; padding: 14px; border: 1px solid #ccc; background: #fafafa; white-space: pre-wrap; }
  </style>
</head>
<body>
  <h2>Kiểm thử CN22 &amp; CN23 - EduSolve</h2>

  <label for="subject">Môn học</label>
  <input id="subject" type="text" value="Lập trình C++">

  <label for="question">Đề bài / Câu hỏi</label>
  <textarea id="question" rows="3">Viết hàm hoán đổi giá trị hai số nguyên a và b trong C++ sử dụng con trỏ.</textarea>

  <label for="solution">Lời giải của người học (dùng cho nút Đánh giá lời giải - CN23)</label>
  <textarea id="solution" rows="5">void swapNum(int* a, int* b) {
    int temp = *a;
    *a = *b;
    *b = temp;
}</textarea>

  <div class="actions">
    <button type="button" onclick="sendRequest('hint')">Gợi ý hướng giải (CN22)</button>
    <button type="button" onclick="sendRequest('evaluate')">Đánh giá lời giải (CN23)</button>
  </div>

  <div id="output">Kết quả sẽ hiển thị tại đây...</div>

  <script>
    async function sendRequest(action) {
      const out = document.getElementById('output');
      out.textContent = 'Đang gửi yêu cầu tới Gemini API...';

      const payload = {
        action: action,
        subject: document.getElementById('subject').value,
        question_content: document.getElementById('question').value,
        user_solution: document.getElementById('solution').value
      };

      try {
        const res = await fetch('api/ai_assist.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
          out.textContent = 'Lỗi: ' + (data.error || ('HTTP ' + res.status));
          return;
        }
        out.textContent = data.result;
      } catch (err) {
        out.textContent = 'Lỗi gửi yêu cầu: ' + err.message;
      }
    }
  </script>
</body>
</html>