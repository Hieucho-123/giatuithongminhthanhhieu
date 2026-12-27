<?php
/** Theo dõi tiến độ, chỉ truy vấn đơn thuộc mã khách hàng trong session. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('khachhang');
$customerId = (int)(currentUser()['customer_id'] ?? 0);
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($customerId < 1 || !$id || $id < 1) { setFlash('danger', 'Mã đơn hàng không hợp lệ.'); redirect('customer/my-orders.php'); }
$pdo = getPDO();
$stmt = $pdo->prepare('SELECT dh.ma_dh, dh.ma_kh, dh.ma_tt, dh.ngay_tao, dh.ngay_hen_tra, dh.tong_tien, dh.ghi_chu, tt.ten_trang_thai, th.trang_thai AS trang_thai_thanh_toan FROM DON_HANG dh JOIN TRANG_THAI tt ON tt.ma_tt = dh.ma_tt LEFT JOIN THANH_TOAN th ON th.ma_dh = dh.ma_dh WHERE dh.ma_dh = :id AND dh.ma_kh = :customer_id LIMIT 1');
$stmt->execute(['id' => $id, 'customer_id' => $customerId]);
$order = $stmt->fetch();
if (!$order) { setFlash('danger', 'Không tìm thấy đơn hàng của bạn.'); redirect('customer/my-orders.php'); }
$statuses = $pdo->query('SELECT ma_tt, ten_trang_thai FROM TRANG_THAI ORDER BY thu_tu')->fetchAll();
$historyQuery = $pdo->prepare('SELECT ma_tt, ngay_cap_nhat, ghi_chu FROM LICH_SU_TRANG_THAI WHERE ma_dh = :id ORDER BY ngay_cap_nhat, ma_ls');
$historyQuery->execute(['id' => $id]);
$historyByStatus = [];
foreach ($historyQuery->fetchAll() as $historyRow) $historyByStatus[(int)$historyRow['ma_tt']] = $historyRow;
$items = $pdo->prepare('SELECT ct.loai_do, ct.khoi_luong, ct.don_gia, ct.thanh_tien, dv.ten_dv, dv.don_vi_tinh FROM CHI_TIET_DON_HANG ct JOIN DICH_VU dv ON dv.ma_dv = ct.ma_dv WHERE ct.ma_dh = :id ORDER BY ct.ma_ctdh');
$items->execute(['id' => $id]);
$lines = $items->fetchAll();
$pageTitle = 'Theo dõi ' . orderCode($id);
require __DIR__ . '/../includes/header.php';
?>
<span class="visually-hidden" data-auto-refresh-seconds="30">Trang sẽ tự làm mới để cập nhật tiến độ.</span>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h1 class="h4 mb-1">Theo dõi đơn <?= e(orderCode($id)) ?></h1><span class="status-badge <?= e(statusBadgeClass($order['ten_trang_thai'])) ?>"><?= e($order['ten_trang_thai']) ?></span></div><a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/customer/my-orders.php">Quay lại đơn của tôi</a></div>
<?php if ((int)$order['ma_tt'] === 6): ?><div class="alert alert-success order-ready-alert"><strong><i class="bi bi-check-circle-fill me-2"></i>Đồ của bạn đã hoàn thành!</strong> Bạn có thể đến tiệm nhận đồ theo lịch hẹn <?= e(formatDate($order['ngay_hen_tra'])) ?>.</div><?php endif; ?>
<div class="panel-card mb-3"><h2 class="panel-title">Tiến độ xử lý</h2><ol class="customer-tracking-steps">
<?php foreach ($statuses as $status): $done = (int)$status['ma_tt'] <= (int)$order['ma_tt']; $current = (int)$status['ma_tt'] === (int)$order['ma_tt']; $stepHistory = $historyByStatus[(int)$status['ma_tt']] ?? null; ?><li class="<?= $done ? 'is-done' : '' ?> <?= $current ? 'is-current' : '' ?>"><span class="tracking-mark"><?= $done ? '✓' : '○' ?></span><span><?= e($status['ten_trang_thai']) ?><?php if ($stepHistory): ?><small class="d-block text-secondary"><?= e(formatDate($stepHistory['ngay_cap_nhat'])) ?></small><?php endif; ?></span><?php if ($current): ?><small class="text-secondary ms-2">Đang ở bước này</small><?php endif; ?></li><?php endforeach; ?>
</ol><div class="row g-2 mt-2 text-secondary small"><div class="col-sm-6">Ngày tạo: <?= e(formatDate($order['ngay_tao'])) ?></div><div class="col-sm-6">Ngày hẹn trả: <?= e(formatDate($order['ngay_hen_tra'])) ?></div></div></div>
<div class="panel-card"><h2 class="panel-title">Dịch vụ đã đặt</h2><div class="table-responsive"><table class="table"><thead><tr><th>Dịch vụ</th><th>Loại đồ</th><th class="text-end">Khối lượng</th><th class="text-end">Thành tiền</th></tr></thead><tbody><?php foreach ($lines as $line): ?><tr><td><?= e($line['ten_dv']) ?></td><td><?= e($line['loai_do']) ?></td><td class="text-end"><?= e(number_format((float)$line['khoi_luong'], 2, ',', '.')) ?> <?= e($line['don_vi_tinh']) ?></td><td class="text-end"><?= e(formatMoney($line['thanh_tien'])) ?></td></tr><?php endforeach; ?><tr class="fw-bold"><td colspan="3" class="text-end">Tổng tiền</td><td class="text-end"><?= e(formatMoney($order['tong_tien'])) ?></td></tr></tbody></table></div>
    <?php if ($order['trang_thai_thanh_toan'] !== 'da_thanh_toan'): ?><a class="btn btn-primary mt-3" href="<?= e(BASE_URL) ?>/customer/pay.php?id=<?= e($id) ?>">Thanh toán trực tuyến mô phỏng</a><?php else: ?><span class="badge text-bg-success mt-3">Đã thanh toán</span><?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
