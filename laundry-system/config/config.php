<?php
/** Cấu hình chung của ứng dụng. Sửa BASE_URL nếu đổi tên thư mục. */
declare(strict_types=1);

if (!defined('BASE_URL')) {
    define('BASE_URL', '/laundry-system');
    define('APP_NAME', 'Hệ thống quản lý tiệm giặt ủi thông minh');
    define('TIMEZONE', 'Asia/Ho_Chi_Minh');
}

date_default_timezone_set(TIMEZONE);
if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL !== '' ? BASE_URL . '/' : '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
