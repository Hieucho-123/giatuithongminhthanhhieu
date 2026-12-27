<?php
/** Đăng xuất chỉ qua POST có CSRF token, đồng thời xóa cookie ghi nhớ. */
require_once __DIR__ . '/../includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    http_response_code(400);
    exit('Yêu cầu không hợp lệ. Hãy quay lại trang và thử lại.');
}
$_SESSION = [];
$basePath = rtrim((string)BASE_URL, '/');
$rememberCookiePaths = array_unique(array_filter([
    '/',
    $basePath,
    $basePath . '/',
    $basePath . '/auth',
    $basePath . '/auth/',
]));
foreach ($rememberCookiePaths as $path) {
    setcookie('laundry_remember', '', [
        'expires' => time() - 3600,
        'path' => $path,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    $sessionCookiePaths = array_unique(array_filter(array_merge($rememberCookiePaths, [$params['path']])));
    foreach ($sessionCookiePaths as $path) {
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $path,
            'domain' => $params['domain'] ?? '',
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => 'Lax',
        ]);
    }
}
session_destroy();
redirect('auth/login.php');
