USE EduSolve;
GO

-- Chèn 10 cấp độ thăng cấp theo kế hoạch
INSERT INTO Levels (LevelNumber, Title, RequiredSolvedCount)
SELECT v.LevelNumber, v.Title, v.RequiredSolvedCount
FROM (VALUES
    (1, N'Tân binh', 0),
    (2, N'Người học hỏi', 5),
    (3, N'Người hỗ trợ', 10),
    (4, N'Người chia sẻ', 20),
    (5, N'Người giải đáp', 35),
    (6, N'Người giải đáp nâng cao', 50),
    (7, N'Chuyên gia', 75),
    (8, N'Bậc thầy kiến thức', 100),
    (9, N'Nhà thông thái', 150),
    (10, N'Huyền thoại tri thức', 200)
) AS v(LevelNumber, Title, RequiredSolvedCount)
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.Levels AS l WHERE l.LevelNumber = v.LevelNumber
);
GO

-- Chèn các môn học mẫu
INSERT INTO Subjects (SubjectName, Description)
SELECT v.SubjectName, v.Description
FROM (VALUES
    (N'Toán học', N'Đại số, giải tích, hình học và xác suất'),
    (N'Tin học', N'Lập trình, cấu trúc dữ liệu, mạng máy tính và CSDL'),
    (N'Tiếng Anh', N'Ngữ pháp, từ vựng, đọc hiểu và viết')
) AS v(SubjectName, Description)
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.Subjects AS s WHERE s.SubjectName = v.SubjectName
);
GO

-- Chèn tài khoản mẫu (mật khẩu mẫu cần thay bằng password_hash() trong PHP khi chạy thật)
INSERT INTO Users (FullName, Email, PasswordHash, Role, SolvedCount, CurrentLevelId)
SELECT v.FullName, v.Email, v.PasswordHash, v.Role, v.SolvedCount, v.CurrentLevelId
FROM (VALUES
    (N'Quản trị viên EduSolve', 'admin@edusolve.local', 'hash_demo_admin', 'Admin', 0, 1),
    (N'Nguyễn Minh An', 'an.student@edusolve.local', 'hash_demo_student1', 'Student', 12, 3),
    (N'Trần Bảo Châu', 'chau.student@edusolve.local', 'hash_demo_student2', 'Student', 3, 1)
) AS v(FullName, Email, PasswordHash, Role, SolvedCount, CurrentLevelId)
WHERE NOT EXISTS (
    SELECT 1 FROM dbo.Users AS u WHERE u.Email = v.Email
);
GO

-- Chèn câu hỏi mẫu
INSERT INTO Questions (UserId, SubjectId, Title, Content, Status) VALUES
(3, 1, N'Giải phương trình bậc hai', N'Cho phương trình x^2 - 5x + 6 = 0, hãy trình bày cách giải.', 'Open'),
(3, 2, N'Cách sử dụng vòng lặp C++?', N'Khi nào nên dùng for và khi nào nên dùng while trong C++?', 'Open');
GO

-- Chèn lời giải mẫu
INSERT INTO Answers (QuestionId, UserId, Content, IsAccepted, IsAIGenerated) VALUES
(1, 2, N'Phân tích thành (x - 2)(x - 3) = 0 nên nghiệm là x = 2 hoặc x = 3.', 0, 0),
(2, 2, N'Dùng for khi biết trước số lần lặp, dùng while khi lặp theo điều kiện.', 0, 0);
GO