IF DB_ID(N'EduSolve') IS NULL
BEGIN
    CREATE DATABASE EduSolve;
END
GO

USE EduSolve;
GO

-- 1. Bảng cấp độ (10 cấp độ theo kế hoạch)
CREATE TABLE Levels (
    LevelId INT IDENTITY(1,1) PRIMARY KEY,
    LevelNumber INT NOT NULL UNIQUE CHECK (LevelNumber BETWEEN 1 AND 10),
    Title NVARCHAR(100) NOT NULL,
    RequiredSolvedCount INT NOT NULL CHECK (RequiredSolvedCount >= 0)
);
GO

-- 2. Bảng người dùng
CREATE TABLE Users (
    UserId INT IDENTITY(1,1) PRIMARY KEY,
    FullName NVARCHAR(120) NOT NULL,
    Email VARCHAR(150) NOT NULL UNIQUE,
    PasswordHash VARCHAR(255) NOT NULL,
    Role VARCHAR(20) NOT NULL DEFAULT 'Student' CHECK (Role IN ('Student', 'Admin')),
    SolvedCount INT NOT NULL DEFAULT 0 CHECK (SolvedCount >= 0),
    CurrentLevelId INT NOT NULL DEFAULT 1,
    IsActive BIT NOT NULL DEFAULT 1,
    CreatedAt DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
    CONSTRAINT FK_Users_Levels FOREIGN KEY (CurrentLevelId) REFERENCES Levels(LevelId)
);
GO

-- 3. Bảng môn học
CREATE TABLE Subjects (
    SubjectId INT IDENTITY(1,1) PRIMARY KEY,
    SubjectName NVARCHAR(100) NOT NULL UNIQUE,
    Description NVARCHAR(255) NULL,
    CreatedAt DATETIME2 NOT NULL DEFAULT SYSDATETIME()
);
GO

-- 4. Bảng câu hỏi
CREATE TABLE Questions (
    QuestionId INT IDENTITY(1,1) PRIMARY KEY,
    UserId INT NOT NULL,
    SubjectId INT NOT NULL,
    Title NVARCHAR(255) NOT NULL,
    Content NVARCHAR(MAX) NOT NULL,
    ImagePath NVARCHAR(255) NULL,
    Status VARCHAR(20) NOT NULL DEFAULT 'Open' CHECK (Status IN ('Open', 'Solved', 'Hidden')),
    AcceptedAnswerId INT NULL,
    CreatedAt DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
    CONSTRAINT FK_Questions_Users FOREIGN KEY (UserId) REFERENCES Users(UserId),
    CONSTRAINT FK_Questions_Subjects FOREIGN KEY (SubjectId) REFERENCES Subjects(SubjectId)
);
GO

-- 5. Bảng lời giải
CREATE TABLE Answers (
    AnswerId INT IDENTITY(1,1) PRIMARY KEY,
    QuestionId INT NOT NULL,
    UserId INT NOT NULL,
    Content NVARCHAR(MAX) NOT NULL,
    IsAccepted BIT NOT NULL DEFAULT 0,
    IsAIGenerated BIT NOT NULL DEFAULT 0,
    Status VARCHAR(20) NOT NULL DEFAULT 'Active' CHECK (Status IN ('Active', 'Violated')),
    CreatedAt DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
    CONSTRAINT FK_Answers_Questions FOREIGN KEY (QuestionId) REFERENCES Questions(QuestionId) ON DELETE CASCADE,
    CONSTRAINT FK_Answers_Users FOREIGN KEY (UserId) REFERENCES Users(UserId)
);
GO

-- Ràng buộc khóa ngoại cho AcceptedAnswerId của Questions
ALTER TABLE Questions
ADD CONSTRAINT FK_Questions_AcceptedAnswer
FOREIGN KEY (AcceptedAnswerId) REFERENCES Answers(AnswerId);
GO

-- Mỗi câu hỏi chỉ có tối đa 1 lời giải được chấp nhận tại một thời điểm
CREATE UNIQUE INDEX UX_Answers_OneAcceptedPerQuestion
ON Answers(QuestionId)
WHERE IsAccepted = 1;
GO

-- 6. Bảng lịch sử thăng cấp
CREATE TABLE LevelHistory (
    HistoryId INT IDENTITY(1,1) PRIMARY KEY,
    UserId INT NOT NULL,
    OldLevelId INT NOT NULL,
    NewLevelId INT NOT NULL,
    SolvedCountAtChange INT NOT NULL CHECK (SolvedCountAtChange >= 0),
    Reason NVARCHAR(255) NULL,
    ChangedAt DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
    CONSTRAINT FK_LevelHistory_Users FOREIGN KEY (UserId) REFERENCES Users(UserId),
    CONSTRAINT FK_LevelHistory_OldLevel FOREIGN KEY (OldLevelId) REFERENCES Levels(LevelId),
    CONSTRAINT FK_LevelHistory_NewLevel FOREIGN KEY (NewLevelId) REFERENCES Levels(LevelId)
);
GO

-- 7. Bảng báo cáo vi phạm
CREATE TABLE Reports (
    ReportId INT IDENTITY(1,1) PRIMARY KEY,
    ReporterId INT NOT NULL,
    TargetType VARCHAR(20) NOT NULL CHECK (TargetType IN ('Question', 'Answer')),
    TargetId INT NOT NULL,
    Reason NVARCHAR(500) NOT NULL,
    Status VARCHAR(20) NOT NULL DEFAULT 'Pending' CHECK (Status IN ('Pending', 'Resolved', 'Rejected')),
    CreatedAt DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
    CONSTRAINT FK_Reports_Users FOREIGN KEY (ReporterId) REFERENCES Users(UserId)
);
GO

-- 8. Bảng lịch sử tương tác AI
CREATE TABLE AIInteractions (
    InteractionId INT IDENTITY(1,1) PRIMARY KEY,
    UserId INT NOT NULL,
    QuestionId INT NOT NULL,
    AnswerId INT NULL,
    InteractionType VARCHAR(20) NOT NULL CHECK (InteractionType IN ('Hint', 'Review')),
    PromptSummary NVARCHAR(1000) NULL,
    AIResponse NVARCHAR(MAX) NOT NULL,
    Status VARCHAR(20) NOT NULL DEFAULT 'Success' CHECK (Status IN ('Success', 'Error')),
    CreatedAt DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
    CONSTRAINT FK_AIInteractions_Users FOREIGN KEY (UserId) REFERENCES Users(UserId),
    CONSTRAINT FK_AIInteractions_Questions FOREIGN KEY (QuestionId) REFERENCES Questions(QuestionId),
    CONSTRAINT FK_AIInteractions_Answers FOREIGN KEY (AnswerId) REFERENCES Answers(AnswerId)
);
GO