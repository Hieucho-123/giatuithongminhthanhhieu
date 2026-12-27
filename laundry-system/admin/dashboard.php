<?php
/** Tổng quan hoạt động theo ngày, trạng thái đơn và doanh thu. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin', 'nhanvien');
$pdo = getPDO();

$todayOrdersQuery = $pdo->prepare('SELECT COUNT(*) FROM DON_HANG WHERE ngay_tao >= CURDATE() AND ngay_tao < DATE_ADD(CURDATE(), INTERVAL 1 DAY)');
$todayOrdersQuery->execute();
$todayOrders = (int)$todayOrdersQuery->fetchColumn();
$waitingQuery = $pdo->prepare('SELECT COUNT(*) FROM DON_HANG WHERE ma_tt IN (1, 2)');
$waitingQuery->execute();
$waitingOrders = (int)$waitingQuery->fetchColumn();
$washingQuery = $pdo->prepare('SELECT COUNT(*) FROM DON_HANG WHERE ma_tt = 3');
$washingQuery->execute();
$washingOrders = (int)$washingQuery->fetchColumn();
$dryingQuery = $pdo->prepare('SELECT COUNT(*) FROM DON_HANG WHERE ma_tt = 4');
$dryingQuery->execute();
$dryingOrders = (int)$dryingQuery->fetchColumn();
$completedQuery = $pdo->prepare('SELECT COUNT(*) FROM DON_HANG WHERE ma_tt = 6');
$completedQuery->execute();
$completedOrders = (int)$completedQuery->fetchColumn();
$revenueQuery = $pdo->prepare("SELECT COALESCE(SUM(so_tien), 0) FROM THANH_TOAN WHERE trang_thai = 'da_thanh_toan' AND ngay_thanh_toan >= CURDATE() AND ngay_thanh_toan < DATE_ADD(CURDATE(), INTERVAL 1 DAY)");
$revenueQuery->execute();
$todayRevenue = (float)$revenueQuery->fetchColumn();

$recentQuery = $pdo->query(
    'SELECT dh.ma_dh, dh.ngay_tao, dh.ngay_hen_tra, dh.tong_tien, dh.ma_tt,
            kh.ho_ten AS ten_khach, tt.ten_trang_thai
     FROM DON_HANG dh JOIN KHACH_HANG kh ON kh.ma_kh = dh.ma_kh
     JOIN TRANG_THAI tt ON tt.ma_tt = dh.ma_tt
     ORDER BY dh.ngay_tao DESC, dh.ma_dh DESC LIMIT 10'
);
$recentOrders = $recentQuery->fetchAll();
$pageTitle = 'Tổng quan';
require __DIR__ . '/../includes/header.php';
?>
<div class="welcome-row"><div><h1>Xin chào, <?= e(currentUser()['name'] ?? 'bạn') ?>!</h1><p class="text-secondary mb-0">Tóm tắt hoạt động của tiệm hôm nay.</p></div><span class="today-label"><i class="bi bi-calendar3 me-2"></i><?= e(date('d/m/Y')) ?></span></div>
<div class="row g-3 mt-1">
    <div class="col-12 col-sm-6 col-xl-4"><div class="stat-card"><div class="stat-icon blue"><i class="bi bi-bag"></i></div><div><span>Tổng đơn hôm nay</span><strong><?= e($todayOrders) ?></strong></div></div></div>
    <div class="col-12 col-sm-6 col-xl-4"><div class="stat-card"><div class="stat-icon orange"><i class="bi bi-hourglass-split"></i></div><div><span>Đơn đang chờ</span><strong><?= e($waitingOrders) ?></strong></div></div></div>
    <div class="col-12 col-sm-6 col-xl-4"><div class="stat-card"><div class="stat-icon blue"><i class="bi bi-water"></i></div><div><span>Đang giặt</span><strong><?= e($washingOrders) ?></strong></div></div></div>
    <div class="col-12 col-sm-6 col-xl-4"><div class="stat-card"><div class="stat-icon purple"><i class="bi bi-wind"></i></div><div><span>Đang sấy</span><strong><?= e($dryingOrders) ?></strong></div></div></div>
    <div class="col-12 col-sm-6 col-xl-4"><div class="stat-card"><div class="stat-icon green"><i class="bi bi-check-circle"></i></div><div><span>Đã hoàn thành</span><strong><?= e($completedOrders) ?></strong></div></div></div>
    <div class="col-12 col-sm-6 col-xl-4"><div class="stat-card"><div class="stat-icon purple"><i class="bi bi-cash-coin"></i></div><div><span>Doanh thu hôm nay</span><strong class="money-value"><?= e(formatMoney($todayRevenue)) ?></strong></div></div></div>
</div>
<div class="row g-3 mt-1">
    <div class="col-12 col-xl-7"><div class="panel-card h-100"><h2 class="panel-title">Doanh thu 7 ngày gần nhất</h2><div class="chart-error" role="status"></div><div class="chart-box"><canvas id="revenueChart" aria-label="Biểu đồ doanh thu bảy ngày gần nhất"></canvas></div></div></div>
    <div class="col-12 col-xl-5"><div class="panel-card h-100"><h2 class="panel-title">Số đơn theo trạng thái</h2><div class="chart-error" role="status"></div><div class="chart-box chart-box-pie"><canvas id="statusChart" aria-label="Biểu đồ số đơn theo trạng thái"></canvas></div></div></div>
</div>
<div class="panel-card mt-3"><div class="d-flex justify-content-between align-items-center gap-2 mb-3"><h2 class="panel-title mb-0">Đơn hàng gần đây</h2><a href="<?= e(BASE_URL) ?>/admin/orders/index.php">Xem tất cả</a></div>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày tạo</th><th>Hẹn trả</th><th>Trạng thái</th><th class="text-end">Tổng tiền</th><th></th></tr></thead><tbody>
    <?php if (!$recentOrders): ?><tr><td colspan="7" class="text-center text-secondary py-4">Chưa có đơn hàng.</td></tr><?php endif; ?>
    <?php foreach ($recentOrders as $order): $late = (int)$order['ma_tt'] < 7 && strtotime($order['ngay_hen_tra']) < time(); ?><tr class="<?= $late ? 'table-danger' : '' ?>"><td class="fw-semibold"><?= e(orderCode($order['ma_dh'])) ?><?= $late ? ' <span class="badge text-bg-danger">Quá hạn</span>' : '' ?></td><td><?= e($order['ten_khach']) ?></td><td><?= e(formatDate($order['ngay_tao'])) ?></td><td><?= e(formatDate($order['ngay_hen_tra'])) ?></td><td><span class="status-badge <?= e(statusBadgeClass($order['ten_trang_thai'])) ?>"><?= e($order['ten_trang_thai']) ?></span></td><td class="text-end text-nowrap"><?= e(formatMoney($order['tong_tien'])) ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/admin/orders/detail.php?id=<?= e($order['ma_dh']) ?>">Chi tiết</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
</div>
<script src="<?= e(BASE_URL) ?>/assets/js/charts.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
