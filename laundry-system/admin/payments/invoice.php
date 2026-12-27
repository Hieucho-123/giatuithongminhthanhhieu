<?php
/** Hóa đơn bán dịch vụ giặt ủi, hỗ trợ in từ trình duyệt. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin', 'nhanvien');
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { setFlash('danger', 'Mã đơn hàng không hợp lệ.'); redirect('admin/payments/index.php'); }
$pdo = getPDO();
$stmt = $pdo->prepare('SELECT dh.*, kh.ho_ten AS ten_khach, kh.so_dien_thoai, kh.dia_chi, kh.email, nv.ho_ten AS ten_nhan_vien, tt.ten_trang_thai, th.phuong_thuc, th.so_tien AS tien_da_thanh_toan, th.trang_thai AS trang_thai_thanh_toan, th.ngay_thanh_toan FROM DON_HANG dh JOIN KHACH_HANG kh ON kh.ma_kh = dh.ma_kh JOIN TRANG_THAI tt ON tt.ma_tt = dh.ma_tt LEFT JOIN NHAN_VIEN nv ON nv.ma_nv = dh.ma_nv LEFT JOIN THANH_TOAN th ON th.ma_dh = dh.ma_dh WHERE dh.ma_dh = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$order = $stmt->fetch();
if (!$order) { setFlash('danger', 'Không tìm thấy đơn hàng để lập hóa đơn.'); redirect('admin/payments/index.php'); }
$items = $pdo->prepare('SELECT ct.*, dv.ten_dv, dv.don_vi_tinh FROM CHI_TIET_DON_HANG ct JOIN DICH_VU dv ON dv.ma_dv = ct.ma_dv WHERE ct.ma_dh = :id ORDER BY ct.ma_ctdh');
$items->execute(['id' => $id]);
$lines = $items->fetchAll();
$shop = getShopSettings();
$methodNames = ['tien_mat' => 'Tiền mặt', 'chuyen_khoan' => 'Chuyển khoản', 'online_mo_phong' => 'Online mô phỏng'];
$pageTitle = 'Hóa đơn ' . orderCode($id);
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center gap-2 mb-3 invoice-actions"><a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/admin/payments/index.php">Quay lại</a><button class="btn btn-primary" type="button" onclick="window.print()"><i class="bi bi-printer me-2"></i>In hóa đơn</button></div>
<article class="invoice-paper">
    <header class="invoice-heading"><div><div class="invoice-shop-name"><?= e($shop['ten_tiem'] ?? APP_NAME) ?></div><div><?= e($shop['dia_chi'] ?? '') ?></div><div><?= e($shop['so_dien_thoai'] ?? '') ?></div></div><div class="text-end"><h1>HÓA ĐƠN DỊCH VỤ</h1><div class="invoice-code"><?= e(orderCode($id)) ?></div></div></header>
    <div class="invoice-meta row g-3"><div class="col-sm-6"><strong>Khách hàng:</strong> <?= e($order['ten_khach']) ?><br><strong>Số điện thoại:</strong> <?= e($order['so_dien_thoai']) ?><br><strong>Địa chỉ:</strong> <?= e($order['dia_chi'] ?: '—') ?></div><div class="col-sm-6"><strong>Ngày tạo:</strong> <?= e(formatDate($order['ngay_tao'])) ?><br><strong>Hẹn trả:</strong> <?= e(formatDate($order['ngay_hen_tra'])) ?><br><strong>Nhân viên:</strong> <?= e($order['ten_nhan_vien'] ?: '—') ?></div></div>
    <div class="table-responsive invoice-table"><table class="table"><thead><tr><th>#</th><th>Dịch vụ</th><th>Loại đồ</th><th class="text-end">Khối lượng</th><th class="text-end">Đơn giá</th><th class="text-end">Thành tiền</th></tr></thead><tbody><?php foreach ($lines as $index => $line): ?><tr><td><?= $index + 1 ?></td><td><?= e($line['ten_dv']) ?></td><td><?= e($line['loai_do']) ?></td><td class="text-end"><?= e(number_format((float)$line['khoi_luong'], 2, ',', '.')) ?> <?= e($line['don_vi_tinh']) ?></td><td class="text-end"><?= e(formatMoney($line['don_gia'])) ?></td><td class="text-end"><?= e(formatMoney($line['thanh_tien'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
    <div class="invoice-total"><div><span>Tổng cộng</span><strong><?= e(formatMoney($order['tong_tien'])) ?></strong></div><div><span>Đã thanh toán</span><strong><?= e(formatMoney($order['trang_thai_thanh_toan'] === 'da_thanh_toan' ? $order['tien_da_thanh_toan'] : 0)) ?></strong></div><div><span>Còn lại</span><strong><?= e(formatMoney($order['trang_thai_thanh_toan'] === 'da_thanh_toan' ? max(0, (float)$order['tong_tien'] - (float)$order['tien_da_thanh_toan']) : $order['tong_tien'])) ?></strong></div></div>
    <div class="invoice-payment"><strong>Trạng thái:</strong> <?= $order['trang_thai_thanh_toan'] === 'da_thanh_toan' ? 'Đã thanh toán' : 'Chưa thanh toán' ?> · <strong>Phương thức:</strong> <?= e($methodNames[$order['phuong_thuc'] ?? ''] ?? 'Chưa ghi nhận') ?> · <strong>Thời gian:</strong> <?= e(formatDate($order['ngay_thanh_toan'])) ?></div>
    <div class="invoice-thanks">Cảm ơn quý khách đã sử dụng dịch vụ!</div>
</article>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
