<?php
/** Các hàm tiện ích dùng chung trong dự án. */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

/** Mã hóa dữ liệu trước khi in ra HTML để hạn chế XSS. */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatMoney(int|float|string|null $amount): string
{
    return number_format((float)($amount ?? 0), 0, ',', '.') . ' ₫';
}

function formatDate(?string $date, string $format = 'd/m/Y H:i'): string
{
    if (!$date) return '—';
    $time = strtotime($date);
    return $time === false ? '—' : date($format, $time);
}

/** Chuyển hướng nội bộ rồi dừng xử lý trang. */
function redirect(string $path): void
{
    if (!preg_match('~^https?://~i', $path)) $path = BASE_URL . '/' . ltrim($path, '/');
    header('Location: ' . $path);
    exit;
}

function csrfToken(): string
{
    if (empty($_SESSION['_csrf_token'])) $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . e(csrfToken()) . '">';
}

/** Kiểm tra token của biểu mẫu POST trước khi xử lý dữ liệu. */
function verifyCsrfToken(): bool
{
    $sent = $_POST['_csrf_token'] ?? '';
    return is_string($sent) && isset($_SESSION['_csrf_token']) && hash_equals($_SESSION['_csrf_token'], $sent);
}

function setFlash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** Lấy và xóa thông báo sẽ chỉ hiển thị một lần. */
function getFlashMessages(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($messages) ? $messages : [];
}

/** Tạo mã hiển thị DH00001 từ khóa chính tự tăng của đơn hàng. */
function orderCode(int|string $id): string
{
    return 'DH' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
}

function getShopSettings(): array
{
    $file = __DIR__ . '/../config/settings.json';
    $settings = is_file($file) ? json_decode((string)file_get_contents($file), true) : [];
    return is_array($settings) ? $settings : [];
}

function statusBadgeClass(?string $status): string
{
    return match ($status) {
        'Đã tiếp nhận' => 'status-received', 'Đang phân loại' => 'status-sorting',
        'Đang giặt' => 'status-washing', 'Đang sấy' => 'status-drying',
        'Đang ủi' => 'status-ironing', 'Đã hoàn thành' => 'status-completed',
        'Đã giao' => 'status-delivered', default => 'status-default',
    };
}
