<?php
/** Phần đầu layout dùng chung cho các trang đã đăng nhập. */
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? APP_NAME;
$user = currentUser();
$shop = getShopSettings();
$scriptRoute = trim(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$baseRoute = trim(BASE_URL, '/');
if ($baseRoute !== '' && str_starts_with($scriptRoute, $baseRoute . '/')) {
    $scriptRoute = substr($scriptRoute, strlen($baseRoute) + 1);
}
$pageContext = preg_replace('/\.php$/i', '', $scriptRoute);
$pageContext = preg_replace('/[^a-zA-Z0-9]+/', '-', (string)$pageContext) ?: 'trang';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e($shop['ten_tiem'] ?? APP_NAME) ?></title>
    <script>window.BASE_URL = <?= json_encode(BASE_URL) ?>; window.CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;</script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css?v=<?= (int)filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="app-page app-page-<?= e($pageContext) ?>">
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="main-area">
        <header class="topbar">
            <button class="btn btn-light d-lg-none" type="button" id="sidebarToggle" aria-label="Mở menu"><i class="bi bi-list"></i></button>
            <div class="topbar-title"><?= e($pageTitle) ?></div>
            <?php if (in_array((string)($user['role'] ?? ''), ['admin', 'nhanvien'], true)): ?>
                <div class="dropdown late-order-dropdown" id="lateOrderBell">
                    <button class="btn btn-light position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Đơn hàng quá hạn">
                        <i class="bi bi-bell"></i><span class="visually-hidden">Đơn quá hạn</span>
                        <span class="badge rounded-pill text-bg-danger late-order-count d-none" id="lateOrderCount" aria-live="polite">0</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-2 late-orders-menu">
                        <h2 class="h6 px-2 py-1 mb-1">Đơn hàng quá hạn</h2>
                        <div id="lateOrderList" class="late-order-list"><div class="small text-secondary px-2 py-2">Đang kiểm tra...</div></div>
                        <a class="dropdown-item small text-primary" href="<?= e(BASE_URL) ?>/admin/orders/index.php">Mở danh sách đơn hàng</a>
                    </div>
                </div>
            <?php endif; ?>
            <div class="topbar-user"><i class="bi bi-person-circle me-2"></i><?= e($user['name'] ?? 'Người dùng') ?></div>
        </header>
        <section class="page-content">
            <?php foreach (getFlashMessages() as $flash): ?>
                <div class="alert alert-<?= e($flash['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
                    <?= e($flash['message'] ?? '') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            <?php endforeach; ?>
