<?php
/** Trang chào công khai; tài khoản đã đăng nhập được chuyển theo vai trò. */
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect(roleHome((string)currentUser()['role']));
}

$shop = getShopSettings();
$flashes = getFlashMessages();
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1F4E9C">
    <title><?= e($shop['ten_tiem'] ?? APP_NAME) ?> | Giặt ủi thông minh</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css?v=<?= (int)filemtime(__DIR__ . '/assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="public-home">
<header class="public-nav">
    <a class="public-brand" href="<?= e(BASE_URL) ?>/" aria-label="Trang chủ <?= e($shop['ten_tiem'] ?? APP_NAME) ?>">
        <img src="<?= e(BASE_URL) ?>/assets/images/logo.svg" alt="">
        <span><?= e($shop['ten_tiem'] ?? APP_NAME) ?></span>
    </a>
    <nav class="d-flex align-items-center gap-2" aria-label="Điều hướng chính">
        <a class="btn btn-outline-primary" href="<?= e(BASE_URL) ?>/auth/login.php">Đăng nhập</a>
        <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/auth/register.php">Đăng ký</a>
    </nav>
</header>

<main>
    <section class="public-hero">
        <div class="public-hero-copy">
            <span class="public-kicker"><i class="bi bi-stars me-1"></i>Chăm sóc quần áo mỗi ngày</span>
            <h1>Giặt sạch nhẹ nhàng.<br><span>Theo dõi thật dễ dàng.</span></h1>
            <p>Đặt dịch vụ giặt ủi, xem tiến độ từng bước và kiểm tra lịch hẹn trả ngay trong tài khoản của bạn.</p>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-primary btn-lg" href="<?= e(BASE_URL) ?>/auth/register.php">Tạo tài khoản khách hàng</a>
                <a class="btn btn-light btn-lg" href="<?= e(BASE_URL) ?>/auth/login.php">Tôi đã có tài khoản</a>
            </div>
            <div class="public-trust"><i class="bi bi-check-circle-fill"></i> Theo dõi trạng thái đơn rõ ràng <i class="bi bi-check-circle-fill ms-2"></i> Hóa đơn dễ tra cứu</div>
        </div>
        <div class="public-hero-art" aria-hidden="true">
            <div class="hero-watermark"><i class="bi bi-droplet-half"></i></div>
            <div class="hero-status-card"><span class="hero-status-icon"><i class="bi bi-check-lg"></i></span><span><strong>Đơn hàng đang được xử lý</strong><small>Cập nhật tiến độ theo từng bước</small></span></div>
            <div class="hero-floating-icon hero-icon-wash"><i class="bi bi-water"></i></div>
            <div class="hero-floating-icon hero-icon-sparkle"><i class="bi bi-stars"></i></div>
        </div>
    </section>

    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= e($flash['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message'] ?? '') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    <?php endforeach; ?>

    <section class="public-section">
        <div class="text-center public-section-heading">
            <span class="public-kicker">Tiện lợi trong từng bước</span>
            <h2>Dịch vụ và thông tin luôn trong tầm tay</h2>
        </div>
        <div class="row g-3">
            <div class="col-md-4"><article class="public-feature-card"><span class="feature-icon"><i class="bi bi-basket2"></i></span><h3>Đặt đơn trực tuyến</h3><p>Chọn dịch vụ, loại đồ, khối lượng ước tính và ngày hẹn trả thuận tiện.</p></article></div>
            <div class="col-md-4"><article class="public-feature-card"><span class="feature-icon feature-icon-green"><i class="bi bi-graph-up-arrow"></i></span><h3>Theo dõi tiến độ</h3><p>Xem đơn đang tiếp nhận, giặt, sấy, ủi hay đã hoàn thành.</p></article></div>
            <div class="col-md-4"><article class="public-feature-card"><span class="feature-icon feature-icon-orange"><i class="bi bi-receipt"></i></span><h3>Thanh toán, hóa đơn</h3><p>Kiểm tra khoản cần thanh toán và xem lại thông tin hóa đơn của bạn.</p></article></div>
        </div>
    </section>

    <section class="public-how-it-works">
        <div><span class="public-kicker">Bắt đầu thật đơn giản</span><h2>Ba bước để gửi đồ giặt</h2></div>
        <ol class="public-steps">
            <li><span>1</span><div><strong>Tạo tài khoản</strong><small>Đăng ký tài khoản khách hàng miễn phí.</small></div></li>
            <li><span>2</span><div><strong>Chọn dịch vụ</strong><small>Nhập đồ cần giặt và ngày hẹn trả.</small></div></li>
            <li><span>3</span><div><strong>Theo dõi đơn</strong><small>Đăng nhập để xem cập nhật từ tiệm.</small></div></li>
        </ol>
    </section>
</main>

<footer class="public-footer">
    <div><strong><?= e($shop['ten_tiem'] ?? APP_NAME) ?></strong><div><?= e($shop['dia_chi'] ?? '') ?></div></div>
    <?php if (!empty($shop['so_dien_thoai'])): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string)$shop['so_dien_thoai'])) ?>"><i class="bi bi-telephone me-1"></i><?= e($shop['so_dien_thoai']) ?></a><?php endif; ?>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
