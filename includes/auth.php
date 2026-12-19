<?php
// includes/auth.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Kiểm tra người dùng đã đăng nhập chưa
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

/**
 * Lấy thông tin người dùng hiện tại từ session
 */
function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Kiểm tra vai trò người dùng (ví dụ: 'Admin' hoặc 'Student')
 */
function hasRole(string $role): bool
{
    if (!isLoggedIn()) {
        return false;
    }
    return strcasecmp((string)($_SESSION['user']['role'] ?? ''), $role) === 0;
}

/**
 * Bắt buộc đăng nhập để truy cập trang
 */
function requireLogin(string $redirectTo = '/EduSolve/login.php'): void
{
    if (!isLoggedIn()) {
        header("Location: {$redirectTo}");
        exit;
    }
}

/**
 * Bắt buộc có quyền cụ thể (ví dụ: 'Admin')
 */
function requireRole(string $role, string $redirectTo = '/EduSolve/index.php'): void
{
    requireLogin();
    if (!hasRole($role)) {
        http_response_code(403);
        header("Location: {$redirectTo}");
        exit;
    }
}

/**
 * Tạo CSRF token đơn giản cho form
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Xác thực CSRF token khi gửi form POST
 */
function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Đăng nhập và lưu thông tin vào session
 */
function loginUser(array $userRow): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'        => (int)$userRow['UserId'],
        'full_name' => (string)$userRow['FullName'],
        'email'     => (string)$userRow['Email'],
        'role'      => (string)($userRow['Role'] ?? 'Student'),
    ];
}

/**
 * Đăng xuất người dùng
 */
function logoutUser(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?: '/',
            $params['domain'] ?: '',
            (bool)($params['secure'] ?? false),
            (bool)($params['httponly'] ?? true)
        );
    }

    session_destroy();
}