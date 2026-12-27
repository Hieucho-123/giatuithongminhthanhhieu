<?php
/** Xem các đơn hàng đã tạo cho một khách hàng cụ thể. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin', 'nhanvien');
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { setFlash('danger', 'Mã khách hàng không hợp lệ.'); redirect('admin/customers/index.php'); }
$pdo = getPDO();
$customerQuery = $pdo->prepare('SELECT ma_kh, ho_ten, so_dien_thoai, dia_chi, email FROM KHACH_HANG WHERE ma_kh = :id LIMIT 1');
$customerQuery->execute(['id' => $id]);
$customer = $customerQuery->fetch();
if (!$customer) { setFlash('danger', 'Không tìm thấy khách hàng.'); redirect('admin/customers/index.php'); }
$ordersQuery = $pdo->prepare('SELECT dh.ma_dh, dh.ngay_tao, dh.ngay_hen_tra, dh.tong_tien, tt.ten_trang_thai FROM DON_HANG dh JOIN TRANG_THAI tt ON tt.ma_tt = dh.ma_tt WHERE dh.ma_kh = :id ORDER BY dh.ngay_tao DESC');
$ordersQuery->execute(['id' => $id]);
$orders = $ordersQuery->fetchAll();
$pageTitle = 'Lịch sử khách hàng';
require __DIR__ . '/../../includes/header.php';
?>
<div class="panel-card mb-3"><div class="d-flex flex-wrap justify-content-between gap-2"><div><h1 class="panel-title mb-1"><?= e($customer['ho_ten']) ?></h1><div class="text-secondary">Mã KH<?= e(str_pad((string)$id, 4, '0', STR_PAD_LEFT)) ?> · <?= e($customer['so_dien_thoai']) ?></div></div><a class="btn btn-outline-primary align-self-start" href="<?= e(BASE_URL) ?>/admin/customers/edit.php?id=<?= e($id) ?>">Sửa hồ sơ</a></div><div class="mt-3"><?= e($customer['email'] ?: 'Chưa có email') ?> · <?= e($customer['dia_chi'] ?: 'Chưa có địa chỉ') ?></div></div>
<div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0">Lịch sử đơn hàng</h2><span class="text-secondary small"><?= e(count($orders)) ?> đơn</span></div>
<div class="table-responsive"><table class="table table-hover"><thead><tr><th>Mã đơn</th><th>Ngày tạo</th><th>Hẹn trả</th><th>Trạng thái</th><th class="text-end">Tổng tiền</th></tr></thead><tbody>
<?php if (!$orders): ?><tr><td colspan="5" class="text-center text-secondary py-4">Khách hàng chưa có đơn hàng.</td></tr><?php endif; ?>
<?php foreach ($orders as $order): ?><tr><td><?= e(orderCode($order['ma_dh'])) ?></td><td><?= e(formatDate($order['ngay_tao'])) ?></td><td><?= e(formatDate($order['ngay_hen_tra'])) ?></td><td><span class="status-badge <?= e(statusBadgeClass($order['ten_trang_thai'])) ?>"><?= e($order['ten_trang_thai']) ?></span></td><td class="text-end"><?= e(formatMoney($order['tong_tien'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<a class="btn btn-light mt-3" href="<?= e(BASE_URL) ?>/admin/customers/index.php">Quay lại danh sách</a>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
