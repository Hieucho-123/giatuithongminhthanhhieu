<?php
/** Danh sách lịch sử chỉ gồm đơn thuộc khách đang đăng nhập. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('khachhang');
$customerId = (int)(currentUser()['customer_id'] ?? 0);
if ($customerId < 1) { setFlash('danger', 'Tài khoản chưa có hồ sơ khách hàng.'); redirect('customer/dashboard.php'); }
$pdo = getPDO();
$completedQuery = $pdo->prepare('SELECT ma_dh, ngay_hen_tra FROM DON_HANG WHERE ma_kh = :customer_id AND ma_tt = 6 ORDER BY ngay_tao DESC');
$completedQuery->execute(['customer_id' => $customerId]);
$completedOrders = $completedQuery->fetchAll();
$stmt = $pdo->prepare('SELECT dh.ma_dh, dh.ngay_tao, dh.ngay_hen_tra, dh.tong_tien, dh.ma_tt, tt.ten_trang_thai, th.trang_thai AS trang_thai_thanh_toan FROM DON_HANG dh JOIN TRANG_THAI tt ON tt.ma_tt = dh.ma_tt LEFT JOIN THANH_TOAN th ON th.ma_dh = dh.ma_dh WHERE dh.ma_kh = :customer_id ORDER BY dh.ngay_tao DESC, dh.ma_dh DESC');
$stmt->execute(['customer_id' => $customerId]);
$orders = $stmt->fetchAll();
$pageTitle = 'Đơn hàng của tôi';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h1 class="h4 mb-1">Đơn hàng của tôi</h1><p class="text-secondary mb-0">Danh sách và tiến độ các đơn đã đặt.</p></div><a class="btn btn-primary" href="<?= e(BASE_URL) ?>/customer/create-order.php"><i class="bi bi-plus-circle me-2"></i>Đặt đơn mới</a></div>
<?php if ($completedOrders): ?><div class="alert alert-success order-ready-alert"><h2 class="h5"><i class="bi bi-bell-fill me-2"></i>Đơn hàng đã hoàn thành</h2><p class="mb-2">Tiệm đã xử lý xong <?= e(count($completedOrders)) ?> đơn. Bạn có thể đến nhận đồ theo thời gian hẹn.</p><?php foreach ($completedOrders as $ready): ?><a class="alert-link me-3" href="<?= e(BASE_URL) ?>/customer/track-order.php?id=<?= e($ready['ma_dh']) ?>"><?= e(orderCode($ready['ma_dh'])) ?> · <?= e(formatDate($ready['ngay_hen_tra'])) ?></a><?php endforeach; ?></div><?php endif; ?>
<div class="table-responsive"><table class="table table-hover"><thead><tr><th>Mã đơn</th><th>Ngày tạo</th><th>Hẹn trả</th><th>Tiến độ</th><th>Thanh toán</th><th class="text-end">Tổng tiền</th><th></th></tr></thead><tbody>
<?php if (!$orders): ?><tr><td colspan="7" class="text-center text-secondary py-4">Bạn chưa có đơn hàng. <a href="<?= e(BASE_URL) ?>/customer/create-order.php">Đặt đơn đầu tiên</a>.</td></tr><?php endif; ?>
<?php foreach ($orders as $order): ?><tr><td class="fw-semibold"><?= e(orderCode($order['ma_dh'])) ?></td><td><?= e(formatDate($order['ngay_tao'])) ?></td><td><?= e(formatDate($order['ngay_hen_tra'])) ?></td><td><span class="status-badge <?= e(statusBadgeClass($order['ten_trang_thai'])) ?>"><?= e($order['ten_trang_thai']) ?></span></td><td><?= $order['trang_thai_thanh_toan'] === 'da_thanh_toan' ? '<span class="badge text-bg-success">Đã thanh toán</span>' : '<span class="badge text-bg-warning">Chưa thanh toán</span>' ?></td><td class="text-end text-nowrap"><?= e(formatMoney($order['tong_tien'])) ?></td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/customer/track-order.php?id=<?= e($order['ma_dh']) ?>">Theo dõi</a><?php if ($order['trang_thai_thanh_toan'] !== 'da_thanh_toan'): ?> <a class="btn btn-sm btn-primary" href="<?= e(BASE_URL) ?>/customer/pay.php?id=<?= e($order['ma_dh']) ?>">Thanh toán</a><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
