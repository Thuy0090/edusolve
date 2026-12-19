USE EduSolveDB;
GO

-- 1. Bảng lưu đúng 10 cấp độ danh hiệu theo số bài
CREATE TABLE levels (
    level_id INT IDENTITY(1,1) PRIMARY KEY,
    level_number INT NOT NULL UNIQUE,
    title NVARCHAR(100) NOT NULL,
    min_posts INT NOT NULL,          -- Số bài tối thiểu để đạt cấp
    badge_color NVARCHAR(20) NULL    -- Mã màu hiển thị theo thiết kế
);
GO

-- 2. Bảng lưu cấp độ và tổng số bài giải thành công của người dùng
CREATE TABLE user_levels (
    user_id INT PRIMARY KEY,
    full_name NVARCHAR(100) NOT NULL,
    current_level INT NOT NULL DEFAULT 1,
    total_posts INT NOT NULL DEFAULT 0,
    updated_at DATETIME DEFAULT GETDATE(),
    CONSTRAINT FK_user_levels_level FOREIGN KEY (current_level) REFERENCES levels(level_number)
);
GO

-- 3. Bảng lưu lịch sử tăng số bài & thăng cấp
CREATE TABLE level_history (
    history_id INT IDENTITY(1,1) PRIMARY KEY,
    user_id INT NOT NULL,
    old_level INT NULL,
    new_level INT NULL,
    posts_added INT NOT NULL DEFAULT 1,
    reason NVARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT GETDATE(),
    CONSTRAINT FK_level_history_user FOREIGN KEY (user_id) REFERENCES user_levels(user_id)
);
GO

-- Thêm chính xác 10 cấp độ danh hiệu theo thiết kế dự án EduSolve
INSERT INTO levels (level_number, title, min_posts, badge_color) VALUES
(1, N'Tân binh', 0, '#94a3b8'),
(2, N'Người học hỏi', 5, '#64748b'),
(3, N'Người hỗ trợ', 10, '#16a34a'),
(4, N'Người chia sẻ', 20, '#16a34a'),
(5, N'Người giải đáp', 35, '#2563eb'),
(6, N'Người giải đáp nâng cao', 50, '#2563eb'),
(7, N'Chuyên gia', 75, '#7c3aed'),
(8, N'Bậc thầy kiến thức', 100, '#7c3aed'),
(9, N'Nhà thông thái', 150, '#d97706'),
(10, N'Huyền thoại tri thức', 200, '#d97706');
GO

-- Dữ liệu mẫu (5 người dùng) để test giao diện levels.php & leaderboard.php
INSERT INTO user_levels (user_id, full_name, current_level, total_posts) VALUES
(1, N'Mai Thị Lệ Đoan', 5, 42),
(2, N'Nguyễn Văn An', 7, 82),
(3, N'Trần Thị Bình', 4, 24),
(4, N'Lê Hoàng Cường', 9, 165),
(5, N'Phạm Minh Dũng', 2, 7);
GO

-- Dữ liệu lịch sử thăng cấp mẫu cho user_id = 1
INSERT INTO level_history (user_id, old_level, new_level, posts_added, reason) VALUES
(1, 1, 2, 5, N'Đạt 5 bài giải đáp đầu tiên'),
(1, 2, 3, 5, N'Cán mốc 10 bài hỗ trợ cộng đồng'),
(1, 3, 4, 10, N'Đạt 20 bài chia sẻ lời giải'),
(1, 4, 5, 15, N'Cán mốc 35 bài giải đáp hữu ích'),
(1, 5, 5, 7, N'Đóng góp thêm 7 bài giải môn Phần mềm mã nguồn mở');
GO