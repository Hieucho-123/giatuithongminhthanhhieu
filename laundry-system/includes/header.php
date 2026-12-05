<?php
/** Phần đầu layout dùng chung cho các trang đã đăng nhập. */
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? APP_NAME;
$user = currentUser();
$shop = getShopSettings();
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
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="main-area">
        <header class="topbar">
            <button class="btn btn-light d-lg-none" type="button" id="sidebarToggle" aria-label="Mở menu"><i class="bi bi-list"></i></button>
            <div class="topbar-title"><?= e($pageTitle) ?></div>
            <div class="topbar-user"><i class="bi bi-person-circle me-2"></i><?= e($user['name'] ?? 'Người dùng') ?></div>
        </header>
        <section class="page-content">
            <?php foreach (getFlashMessages() as $flash): ?>
                <div class="alert alert-<?= e($flash['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
                    <?= e($flash['message'] ?? '') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            <?php endforeach; ?>
