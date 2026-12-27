<?php
/** Chi tiết đơn, tiến trình bảy bước và thao tác chuyển trạng thái kế tiếp. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin', 'nhanvien');
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { setFlash('danger', 'Mã đơn hàng không hợp lệ.'); redirect('admin/orders/index.php'); }
$pdo = getPDO();
$orderQuery = $pdo->prepare(
    'SELECT dh.*, kh.ho_ten AS ten_khach, kh.so_dien_thoai, kh.dia_chi, kh.email,
            nv.ho_ten AS ten_nhan_vien, tt.ten_trang_thai,
            th.trang_thai AS trang_thai_thanh_toan, th.phuong_thuc
     FROM DON_HANG dh JOIN KHACH_HANG kh ON kh.ma_kh = dh.ma_kh
     JOIN TRANG_THAI tt ON tt.ma_tt = dh.ma_tt
     LEFT JOIN NHAN_VIEN nv ON nv.ma_nv = dh.ma_nv
     LEFT JOIN THANH_TOAN th ON th.ma_dh = dh.ma_dh
     WHERE dh.ma_dh = :id LIMIT 1'
);
$orderQuery->execute(['id' => $id]);
$order = $orderQuery->fetch();
if (!$order) { setFlash('danger', 'Không tìm thấy đơn hàng.'); redirect('admin/orders/index.php'); }
$linesQuery = $pdo->prepare('SELECT ct.*, dv.ten_dv, dv.don_vi_tinh FROM CHI_TIET_DON_HANG ct JOIN DICH_VU dv ON dv.ma_dv = ct.ma_dv WHERE ct.ma_dh = :id ORDER BY ct.ma_ctdh');
$linesQuery->execute(['id' => $id]);
$lines = $linesQuery->fetchAll();
$statuses = $pdo->query('SELECT ma_tt, ten_trang_thai FROM TRANG_THAI ORDER BY thu_tu')->fetchAll();
$historyQuery = $pdo->prepare(
    "SELECT ls.ma_tt, ls.ghi_chu, ls.ngay_cap_nhat,
            COALESCE(nv.ho_ten, kh_tk.ho_ten, tk.ten_dang_nhap, 'Hệ thống') AS nguoi_cap_nhat,
            tt.ten_trang_thai
     FROM LICH_SU_TRANG_THAI ls
     JOIN TRANG_THAI tt ON tt.ma_tt = ls.ma_tt
     LEFT JOIN TAI_KHOAN tk ON tk.ma_tk = ls.ma_tk
     LEFT JOIN NHAN_VIEN nv ON nv.ma_nv = tk.ma_nv
     LEFT JOIN KHACH_HANG kh_tk ON kh_tk.ma_kh = tk.ma_kh
     WHERE ls.ma_dh = :id
     ORDER BY ls.ngay_cap_nhat DESC, ls.ma_ls DESC"
);
$historyQuery->execute(['id' => $id]);
$statusHistory = $historyQuery->fetchAll();
$pageTitle = 'Chi tiết ' . orderCode($id);
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h1 class="h4 mb-1">Đơn <?= e(orderCode($id)) ?></h1><span class="status-badge <?= e(statusBadgeClass($order['ten_trang_thai'])) ?>"><?= e($order['ten_trang_thai']) ?></span></div><div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/admin/orders/index.php">Quay lại danh sách</a><a class="btn btn-outline-primary" href="<?= e(BASE_URL) ?>/admin/payments/invoice.php?id=<?= e($id) ?>">Xem hóa đơn</a><?php if ($order['trang_thai_thanh_toan'] !== 'da_thanh_toan'): ?><a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/payments/pay.php?id=<?= e($id) ?>">Ghi nhận thanh toán</a><?php endif; ?></div></div>
<div class="panel-card mb-3"><h2 class="panel-title">Tiến độ xử lý</h2><div class="status-progress">
    <?php foreach ($statuses as $status): $done = (int)$status['ma_tt'] <= (int)$order['ma_tt']; $current = (int)$status['ma_tt'] === (int)$order['ma_tt']; ?>
        <div class="progress-step <?= $done ? 'is-done' : '' ?> <?= $current ? 'is-current' : '' ?>"><span class="progress-dot"><?= $done ? '✓' : (int)$status['ma_tt'] ?></span><span class="progress-label"><?= e($status['ten_trang_thai']) ?></span></div>
    <?php endforeach; ?>
</div>
    <?php if ((int)$order['ma_tt'] < 7): ?><form class="mt-4" method="post" action="<?= e(BASE_URL) ?>/admin/orders/update-status.php" onsubmit="return confirm('Chuyển đơn sang bước tiếp theo: <?= e($statuses[(int)$order['ma_tt']]['ten_trang_thai'] ?? '') ?>?')">
        <?= csrfField() ?><input type="hidden" name="ma_dh" value="<?= e($id) ?>"><button class="btn btn-primary" type="submit"><i class="bi bi-arrow-right-circle me-2"></i>Chuyển sang bước tiếp theo</button>
    </form><?php else: ?><div class="alert alert-success mt-4 mb-0">Đơn hàng đã được giao.</div><?php endif; ?>
</div>
<div class="panel-card mb-3"><h2 class="panel-title">Lịch sử cập nhật</h2><?php if (!$statusHistory): ?><p class="text-secondary mb-0">Chưa có dữ liệu lịch sử cho đơn này.</p><?php else: ?><ol class="list-group list-group-flush"><?php foreach ($statusHistory as $entry): ?><li class="list-group-item px-0"><div class="d-flex flex-wrap justify-content-between gap-2"><strong><?= e($entry['ten_trang_thai']) ?></strong><time class="text-secondary small"><?= e(formatDate($entry['ngay_cap_nhat'])) ?></time></div><div class="text-secondary small"><?= e($entry['nguoi_cap_nhat']) ?><?= $entry['ghi_chu'] !== '' ? ' · ' . e($entry['ghi_chu']) : '' ?></div></li><?php endforeach; ?></ol><?php endif; ?></div>
<div class="row g-3 mb-3"><div class="col-lg-6"><div class="panel-card"><h2 class="panel-title">Thông tin đơn</h2><dl class="row mb-0"><dt class="col-sm-5">Ngày tạo</dt><dd class="col-sm-7"><?= e(formatDate($order['ngay_tao'])) ?></dd><dt class="col-sm-5">Hẹn trả</dt><dd class="col-sm-7 <?= strtotime($order['ngay_hen_tra']) < time() && (int)$order['ma_tt'] < 7 ? 'text-danger fw-bold' : '' ?>"><?= e(formatDate($order['ngay_hen_tra'])) ?></dd><dt class="col-sm-5">Nhân viên xử lý</dt><dd class="col-sm-7"><?= e($order['ten_nhan_vien'] ?: 'Chưa phân công') ?></dd><dt class="col-sm-5">Ghi chú</dt><dd class="col-sm-7"><?= nl2br(e($order['ghi_chu'] ?: 'Không có')) ?></dd><dt class="col-sm-5">Thanh toán</dt><dd class="col-sm-7"><?= $order['trang_thai_thanh_toan'] === 'da_thanh_toan' ? 'Đã thanh toán' : 'Chưa thanh toán' ?><?= $order['phuong_thuc'] ? ' · ' . e($order['phuong_thuc']) : '' ?></dd></dl></div></div>
    <div class="col-lg-6"><div class="panel-card"><h2 class="panel-title">Khách hàng</h2><div class="fw-semibold"><?= e($order['ten_khach']) ?> · KH<?= e(str_pad((string)$order['ma_kh'], 4, '0', STR_PAD_LEFT)) ?></div><div><?= e($order['so_dien_thoai']) ?></div><div><?= e($order['email'] ?: 'Chưa có email') ?></div><div><?= e($order['dia_chi'] ?: 'Chưa có địa chỉ') ?></div></div></div>
</div>
<div class="panel-card"><h2 class="panel-title">Các dịch vụ trong đơn</h2><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Dịch vụ</th><th>Loại đồ</th><th class="text-end">Khối lượng</th><th class="text-end">Đơn giá</th><th class="text-end">Thành tiền</th></tr></thead><tbody>
<?php foreach ($lines as $line): ?><tr><td><?= e($line['ten_dv']) ?></td><td><?= e($line['loai_do']) ?></td><td class="text-end"><?= e(number_format((float)$line['khoi_luong'], 2, ',', '.')) ?> <?= e($line['don_vi_tinh']) ?></td><td class="text-end"><?= e(formatMoney($line['don_gia'])) ?></td><td class="text-end"><?= e(formatMoney($line['thanh_tien'])) ?></td></tr><?php endforeach; ?>
<tr class="fw-bold"><td colspan="4" class="text-end">Tổng cộng</td><td class="text-end"><?= e(formatMoney($order['tong_tien'])) ?></td></tr>
</tbody></table></div></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
