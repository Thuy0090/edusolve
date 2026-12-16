# EduSolve – Website Hỏi Đáp Học Tập Tích Hợp AI & Hệ Thống Thăng Cấp

**Slogan:** Học hỏi, chia sẻ và nâng tầm tri thức  
**Môn học:** Phần mềm mã nguồn mở (OSS) – Nghiên cứu Apache HTTP Server  

## 1. Giới thiệu
EduSolve là nền tảng web hỗ trợ học sinh, sinh viên đăng tải câu hỏi, bài tập để cộng đồng cùng thảo luận và giải đáp. Hệ thống tích hợp **Gemini AI** để gợi ý hướng giải và đánh giá chất lượng lời giải, kết hợp cơ chế **Gamification** (10 cấp độ danh hiệu và bảng xếp hạng) nhằm khuyến khích chia sẻ kiến thức.

## 2. Công nghệ sử dụng
- **Web Server (OSS):** Apache HTTP Server (thông qua XAMPP)
- **Backend:** PHP thuần (kết nối CSDL qua `PDO_SQLSRV` & Microsoft ODBC Driver)
- **Frontend:** HTML5, CSS3, JavaScript, Bootstrap 5, Bootstrap Icons, MathJax, Chart.js
- **Cơ sở dữ liệu:** SQL Server Developer & SSMS
- **Trí tuệ nhân tạo:** Gemini API (Free Tier)

## 3. Cấu trúc thư mục
```text
EduSolve/
├── config/       # Cấu hình kết nối CSDL và Gemini API
├── includes/     # Giao diện dùng chung (header, footer, sidebar) và hàm xử lý
├── actions/      # Xử lý thêm câu hỏi, lời giải, chấp nhận đáp án, báo cáo
├── ai/           # Tích hợp Gemini API (gợi ý & đánh giá lời giải)
├── admin/        # Phân hệ quản trị viên
├── assets/       # CSS, JS, hình ảnh tĩnh
├── uploads/      # Lưu ảnh bài tập người dùng tải lên
├── database/     # Script tạo bảng (edusolve.sql) và dữ liệu mẫu (sample_data.sql)
└── docs/         # Tài liệu phân tích, sơ đồ UML/ERD
