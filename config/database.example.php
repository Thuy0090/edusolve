<?php
// config/database.example.php
// Sao chép file này thành database.php và sửa thông tin theo máy của bạn

function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // Đổi 'localhost' thành tên server trên máy bạn (vd: 'localhost\\SQLEXPRESS' hoặc 'localhost\\MSSQLSERVER02')
    $serverName = getenv('DB_HOST') ?: 'localhost';
    $dbName     = getenv('DB_NAME') ?: 'EduSolve';

    // Nếu dùng tài khoản SQL Server (sa): điền 'sa' và mật khẩu
    // Nếu dùng Windows Authentication: để null cho cả hai dòng dưới
    $username   = getenv('DB_USER') ?: null;
    $password   = getenv('DB_PASS') ?: null;

    $dsn = "sqlsrv:Server={$serverName};Database={$dbName};TrustServerCertificate=yes";

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $username, $password, $options);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Lỗi PDO: ' . $e->getMessage());
    }
}