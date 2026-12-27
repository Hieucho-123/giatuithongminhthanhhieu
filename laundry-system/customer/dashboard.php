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
$completed = $pdo->prepare('SELECT ma_dh, ngay_hen_tra FROM DON_HANG WHERE ma_kh = :id AND ma_tt = 6 ORDER BY ngay_tao DESC');
$completed->execute(['id' => $customerId]);
$completedOrders = $completed->fetchAll();
$notificationQuery = $pdo->prepare('SELECT ma_tb, ma_dh, tieu_de, noi_dung, da_doc, ngay_tao FROM THONG_BAO WHERE ma_kh = :id ORDER BY da_doc ASC, ngay_tao DESC LIMIT 5');
$notificationQuery->execute(['id' => $customerId]);
$notifications = $notificationQuery->fetchAll();
$unreadQuery = $pdo->prepare('SELECT COUNT(*) FROM THONG_BAO WHERE ma_kh = :id AND da_doc = 0');
$unreadQuery->execute(['id' => $customerId]);
$unreadNotifications = (int)$unreadQuery->fetchColumn();
$pageTitle = 'Tổng quan khách hàng';
require __DIR__ . '/../includes/header.php';
?>
<div class="welcome-row"><div><h1>Xin chào, <?= e(currentUser()['name'] ?? 'bạn') ?>!</h1><p class="text-secondary">Theo dõi và quản lý các đơn giặt ủi của bạn.</p></div></div>
<?php if ($completedOrders): ?><div class="alert alert-success order-ready-alert"><h2 class="h5"><i class="bi bi-bell-fill me-2"></i>Tiệm đã hoàn thành đơn hàng của bạn</h2><p class="mb-2">Bạn có <?= e(count($completedOrders)) ?> đơn đã sẵn sàng nhận. Hãy xem chi tiết để kiểm tra lịch hẹn.</p><?php foreach ($completedOrders as $ready): ?><a class="alert-link me-3" href="<?= e(BASE_URL) ?>/customer/track-order.php?id=<?= e($ready['ma_dh']) ?>"><?= e(orderCode($ready['ma_dh'])) ?> · hẹn <?= e(formatDate($ready['ngay_hen_tra'])) ?></a><?php endforeach; ?></div><?php endif; ?>
<div class="row g-3"><div class="col-sm-6"><div class="stat-card"><div class="stat-icon blue"><i class="bi bi-bag-check"></i></div><div><span>Tổng đơn đã đặt</span><strong><?= e($orderCount) ?></strong></div></div></div><div class="col-sm-6"><div class="stat-card"><div class="stat-icon green"><i class="bi bi-arrow-repeat"></i></div><div><span>Đơn đang thực hiện</span><strong><?= e($activeCount) ?></strong></div></div></div></div>
<div class="panel-card mt-3"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><div><h2 class="panel-title mb-1">Thông báo</h2><p class="text-secondary small mb-0"><?= e($unreadNotifications) ?> thông báo chưa đọc</p></div><a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/customer/notifications.php">Xem tất cả</a></div><?php if ($notifications): ?><div class="list-group list-group-flush mt-2"><?php foreach ($notifications as $notice): ?><a class="list-group-item list-group-item-action px-0 <?= (int)$notice['da_doc'] === 0 ? 'fw-semibold' : '' ?>" href="<?= e(BASE_URL) ?>/customer/track-order.php?id=<?= e($notice['ma_dh']) ?>"><span class="d-flex justify-content-between gap-2"><span><?= e($notice['tieu_de']) ?> · <?= e(orderCode($notice['ma_dh'])) ?></span><small class="text-secondary"><?= e(formatDate($notice['ngay_tao'])) ?></small></span><small class="text-secondary fw-normal"><?= e($notice['noi_dung']) ?></small></a><?php endforeach; ?></div><?php else: ?><p class="text-secondary mt-3 mb-0">Chưa có thông báo mới.</p><?php endif; ?></div>
<div class="panel-card mt-3"><h2 class="panel-title">Bạn cần giặt ủi?</h2><p class="text-secondary">Tạo đơn mới và chọn dịch vụ phù hợp. Tiệm sẽ cập nhật trạng thái để bạn tiện theo dõi.</p><a class="btn btn-primary" href="<?= e(BASE_URL) ?>/customer/create-order.php"><i class="bi bi-plus-circle me-2"></i>Đặt đơn mới</a><a class="btn btn-outline-primary ms-2" href="<?= e(BASE_URL) ?>/customer/my-orders.php">Xem đơn của tôi</a></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
