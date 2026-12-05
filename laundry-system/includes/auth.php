<?php
/** Hàm xác thực và kiểm tra quyền truy cập. */
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

function isLoggedIn(): bool { return isset($_SESSION['user']['id'], $_SESSION['user']['role']); }
function currentUser(): ?array { return isLoggedIn() ? $_SESSION['user'] : null; }

function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Vui lòng đăng nhập để tiếp tục.');
        redirect('auth/login.php');
    }
}

/** Cho phép một hoặc nhiều vai trò, ví dụ requireRole('admin', 'nhanvien'). */
function requireRole(string ...$roles): void
{
    requireLogin();
    if (!in_array((string)($_SESSION['user']['role'] ?? ''), $roles, true)) {
        setFlash('danger', 'Bạn không có quyền truy cập chức năng này.');
        redirect('index.php');
    }
}

/** Kiểm tra quyền cho API và luôn trả lỗi đúng định dạng JSON. */
function requireApiRole(string ...$roles): void
{
    header('Content-Type: application/json; charset=utf-8');
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Phiên đăng nhập đã hết hạn'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!in_array((string)($_SESSION['user']['role'] ?? ''), $roles, true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Bạn không có quyền truy cập chức năng này'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function roleHome(string $role): string
{
    return match ($role) {
        'admin', 'nhanvien' => 'admin/dashboard.php',
        'khachhang' => 'customer/dashboard.php', default => 'auth/login.php',
    };
}
