<?php
/** Tổng quan nhanh dành cho quản trị viên và nhân viên. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin', 'nhanvien');

$pdo = getPDO();
$countOrders = $pdo->prepare('SELECT COUNT(*) FROM DON_HANG');
$countOrders->execute();
$totalOrders = (int)$countOrders->fetchColumn();
$countCustomers = $pdo->prepare('SELECT COUNT(*) FROM KHACH_HANG');
$countCustomers->execute();
$totalCustomers = (int)$countCustomers->fetchColumn();
$countActive = $pdo->prepare('SELECT COUNT(*) FROM DON_HANG WHERE ma_tt < 6');
$countActive->execute();
$activeOrders = (int)$countActive->fetchColumn();
$revenue = $pdo->prepare("SELECT COALESCE(SUM(so_tien), 0) FROM THANH_TOAN WHERE trang_thai = 'da_thanh_toan' AND DATE(ngay_thanh_toan) = CURDATE()");
$revenue->execute();
$todayRevenue = (float)$revenue->fetchColumn();
$statusQuery = $pdo->prepare('SELECT tt.ten_trang_thai, COUNT(dh.ma_dh) AS so_don FROM TRANG_THAI tt LEFT JOIN DON_HANG dh ON dh.ma_tt = tt.ma_tt GROUP BY tt.ma_tt, tt.ten_trang_thai ORDER BY tt.thu_tu');
$statusQuery->execute();
$statusRows = $statusQuery->fetchAll();
$pageTitle = 'Tổng quan';
require __DIR__ . '/../includes/header.php';
?>
<div class="welcome-row"><div><h1>Xin chào, <?= e(currentUser()['name'] ?? 'bạn') ?>!</h1><p class="text-secondary mb-0">Tóm tắt hoạt động của tiệm hôm nay.</p></div><span class="today-label"><i class="bi bi-calendar3 me-2"></i><?= e(formatDate(date('Y-m-d'), 'd/m/Y')) ?></span></div>
<div class="row g-3 mt-1">
    <div class="col-12 col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon blue"><i class="bi bi-bag"></i></div><div><span>Tổng đơn hàng</span><strong><?= e($totalOrders) ?></strong></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon green"><i class="bi bi-arrow-repeat"></i></div><div><span>Đơn đang xử lý</span><strong><?= e($activeOrders) ?></strong></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon orange"><i class="bi bi-people"></i></div><div><span>Khách hàng</span><strong><?= e($totalCustomers) ?></strong></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon purple"><i class="bi bi-cash-coin"></i></div><div><span>Thu hôm nay</span><strong class="money-value"><?= e(formatMoney($todayRevenue)) ?></strong></div></div></div>
</div>
<div class="row g-3 mt-1"><div class="col-12 col-xl-8"><div class="panel-card"><h2 class="panel-title">Đơn hàng theo trạng thái</h2><canvas id="orderStatusChart" height="115" aria-label="Biểu đồ số đơn theo trạng thái"></canvas></div></div>
<div class="col-12 col-xl-4"><div class="panel-card h-100"><h2 class="panel-title">Bắt đầu nhanh</h2><p class="text-secondary">Chọn một chức năng để tiếp tục làm việc.</p><a class="quick-link" href="<?= e(BASE_URL) ?>/admin/orders/create.php"><i class="bi bi-plus-circle"></i>Tạo đơn hàng mới</a><a class="quick-link" href="<?= e(BASE_URL) ?>/admin/customers/add.php"><i class="bi bi-person-plus"></i>Thêm khách hàng</a><a class="quick-link" href="<?= e(BASE_URL) ?>/admin/orders/index.php"><i class="bi bi-list-check"></i>Xem danh sách đơn</a></div></div></div>
<script>
const statusLabels = <?= json_encode(array_column($statusRows, 'ten_trang_thai'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
const statusCounts = <?= json_encode(array_map('intval', array_column($statusRows, 'so_don'))) ?>;
new Chart(document.getElementById('orderStatusChart'), {type:'bar', data:{labels:statusLabels, datasets:[{label:'Số đơn', data:statusCounts, backgroundColor:'#1F4E9C', borderRadius:6}]}, options:{responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true, ticks:{precision:0}}}}});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
