<?php
/** Trang tổng quan của khách hàng đã đăng nhập. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('khachhang');
$customerId = (int)(currentUser()['customer_id'] ?? 0);
$pdo = getPDO();
$orders = $pdo->prepare('SELECT COUNT(*) FROM DON_HANG WHERE ma_kh = :id');
$orders->execute(['id' => $customerId]);
$orderCount = (int)$orders->fetchColumn();
$active = $pdo->prepare('SELECT COUNT(*) FROM DON_HANG WHERE ma_kh = :id AND ma_tt < 6');
$active->execute(['id' => $customerId]);
$activeCount = (int)$active->fetchColumn();
$pageTitle = 'Tổng quan khách hàng';
require __DIR__ . '/../includes/header.php';
?>
<div class="welcome-row"><div><h1>Xin chào, <?= e(currentUser()['name'] ?? 'bạn') ?>!</h1><p class="text-secondary">Theo dõi và quản lý các đơn giặt ủi của bạn.</p></div></div>
<div class="row g-3"><div class="col-sm-6"><div class="stat-card"><div class="stat-icon blue"><i class="bi bi-bag-check"></i></div><div><span>Tổng đơn đã đặt</span><strong><?= e($orderCount) ?></strong></div></div></div><div class="col-sm-6"><div class="stat-card"><div class="stat-icon green"><i class="bi bi-arrow-repeat"></i></div><div><span>Đơn đang thực hiện</span><strong><?= e($activeCount) ?></strong></div></div></div></div>
<div class="panel-card mt-3"><h2 class="panel-title">Bạn cần giặt ủi?</h2><p class="text-secondary">Tạo đơn mới và chọn dịch vụ phù hợp. Tiệm sẽ cập nhật trạng thái để bạn tiện theo dõi.</p><a class="btn btn-primary" href="<?= e(BASE_URL) ?>/customer/create-order.php"><i class="bi bi-plus-circle me-2"></i>Đặt đơn mới</a><a class="btn btn-outline-primary ms-2" href="<?= e(BASE_URL) ?>/customer/my-orders.php">Xem đơn của tôi</a></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
