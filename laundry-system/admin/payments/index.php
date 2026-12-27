<?php
/** Tra cứu thanh toán và liên kết đến ghi nhận tiền/hóa đơn. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin', 'nhanvien');
$pdo = getPDO();
$search = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['trang_thai'] ?? '');
$validStatuses = ['chua_thanh_toan', 'da_thanh_toan', 'hoan_tien'];
if (!in_array($status, $validStatuses, true)) $status = '';
$where = [];
$params = [];
if ($status !== '') { $where[] = 'th.trang_thai = :status'; $params['status'] = $status; }
if ($search !== '') {
    if (preg_match('/^DH0*(\d+)$/i', $search, $match) || ctype_digit($search)) {
        $where[] = 'dh.ma_dh = :order_id';
        $params['order_id'] = isset($match[1]) ? (int)$match[1] : (int)$search;
    } else {
        $where[] = 'kh.ho_ten LIKE :customer_name';
        $params['customer_name'] = '%' . $search . '%';
    }
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM THANH_TOAN th JOIN DON_HANG dh ON dh.ma_dh = th.ma_dh JOIN KHACH_HANG kh ON kh.ma_kh = dh.ma_kh ';
$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$total = (int)$count->fetchColumn();
$perPage = 12;
$pageCount = max(1, (int)ceil($total / $perPage));
$page = min(max(1, (int)($_GET['page'] ?? 1)), $pageCount);
$offset = ($page - 1) * $perPage;
$stmt = $pdo->prepare('SELECT th.ma_thanh_toan, th.ma_dh, th.phuong_thuc, th.so_tien, th.trang_thai, th.ngay_thanh_toan, dh.ngay_tao, kh.ho_ten' . $fromSql . $whereSql . ' ORDER BY th.ngay_thanh_toan DESC, th.ma_thanh_toan DESC LIMIT :limit OFFSET :offset');
foreach ($params as $key => $value) $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$payments = $stmt->fetchAll();
$statusNames = ['chua_thanh_toan' => 'Chưa thanh toán', 'da_thanh_toan' => 'Đã thanh toán', 'hoan_tien' => 'Đã hoàn tiền'];
$methodNames = ['tien_mat' => 'Tiền mặt', 'chuyen_khoan' => 'Chuyển khoản', 'online_mo_phong' => 'Online mô phỏng'];
$pageTitle = 'Quản lý thanh toán';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h1 class="h4 mb-1">Thanh toán</h1><div class="text-secondary small">Có <?= e($total) ?> giao dịch</div></div><a class="btn btn-outline-primary" href="<?= e(BASE_URL) ?>/admin/orders/index.php">Xem đơn hàng</a></div>
<form method="get" class="panel-card mb-3"><div class="row g-2 align-items-end"><div class="col-md-5"><label class="form-label" for="q">Mã đơn hoặc tên khách hàng</label><input class="form-control" id="q" name="q" value="<?= e($search) ?>" placeholder="DH00001 hoặc tên khách"></div><div class="col-md-4"><label class="form-label" for="trang_thai">Trạng thái thanh toán</label><select class="form-select" id="trang_thai" name="trang_thai"><option value="">Tất cả</option><?php foreach ($statusNames as $key => $label): ?><option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div><div class="col-auto"><button class="btn btn-primary" type="submit">Lọc</button> <a class="btn btn-light" href="<?= e(BASE_URL) ?>/admin/payments/index.php">Xóa lọc</a></div></div></form>
<div class="table-responsive"><table class="table table-hover"><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Phương thức</th><th>Trạng thái</th><th>Ngày thanh toán</th><th class="text-end">Số tiền</th><th class="text-end">Thao tác</th></tr></thead><tbody>
<?php if (!$payments): ?><tr><td colspan="7" class="text-center text-secondary py-4">Chưa có khoản thanh toán phù hợp.</td></tr><?php endif; ?>
<?php foreach ($payments as $payment): ?><tr><td class="fw-semibold"><?= e(orderCode($payment['ma_dh'])) ?></td><td><?= e($payment['ho_ten']) ?></td><td><?= e($methodNames[$payment['phuong_thuc']] ?? $payment['phuong_thuc']) ?></td><td><span class="badge <?= $payment['trang_thai'] === 'da_thanh_toan' ? 'text-bg-success' : ($payment['trang_thai'] === 'hoan_tien' ? 'text-bg-secondary' : 'text-bg-warning') ?>"><?= e($statusNames[$payment['trang_thai']] ?? $payment['trang_thai']) ?></span></td><td><?= e(formatDate($payment['ngay_thanh_toan'])) ?></td><td class="text-end text-nowrap"><?= e(formatMoney($payment['so_tien'])) ?></td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/admin/payments/invoice.php?id=<?= e($payment['ma_dh']) ?>">Hóa đơn</a><?php if ($payment['trang_thai'] === 'chua_thanh_toan'): ?> <a class="btn btn-sm btn-primary" href="<?= e(BASE_URL) ?>/admin/payments/pay.php?id=<?= e($payment['ma_dh']) ?>">Ghi nhận</a><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php if ($pageCount > 1): ?><nav class="mt-3" aria-label="Phân trang thanh toán"><ul class="pagination justify-content-end"><?php for ($p = 1; $p <= $pageCount; $p++): ?><li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="?<?= e(http_build_query(['q' => $search, 'trang_thai' => $status, 'page' => $p])) ?>"><?= $p ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
