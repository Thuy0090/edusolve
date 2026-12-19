<?php
// config/database.php

function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // Nếu dùng Named Instance như .\SQLEXPRESS thì đổi thành 'localhost\SQLEXPRESS'
    $serverName = getenv('DB_HOST') ?: 'localhost';
    $dbName     = getenv('DB_NAME') ?: 'EduSolve';
    $username   = getenv('DB_USER') ?: 'sa';
    $password   = getenv('DB_PASS') ?: '123456789';

    // TrustServerCertificate=yes giúp kết nối mượt trên môi trường localhost SQL Server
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
