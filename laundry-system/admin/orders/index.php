<?php
/** Tra cứu đơn theo mã/tên khách, trạng thái và khoảng ngày tạo. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin', 'nhanvien');

$pdo = getPDO();
$search = trim((string)($_GET['q'] ?? ''));
$statusFilter = filter_var($_GET['ma_tt'] ?? '', FILTER_VALIDATE_INT);
$statusFilter = $statusFilter && $statusFilter > 0 ? $statusFilter : null;
$from = trim((string)($_GET['tu_ngay'] ?? ''));
$to = trim((string)($_GET['den_ngay'] ?? ''));
$errors = [];
$isDate = static function (string $value): bool {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $value;
};
if ($from !== '' && !$isDate($from)) { $errors[] = 'Ngày bắt đầu không hợp lệ.'; $from = ''; }
if ($to !== '' && !$isDate($to)) { $errors[] = 'Ngày kết thúc không hợp lệ.'; $to = ''; }
if ($from !== '' && $to !== '' && $from > $to) $errors[] = 'Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.';

$where = [];
$params = [];
if ($statusFilter !== null) { $where[] = 'dh.ma_tt = :status'; $params['status'] = $statusFilter; }
if ($from !== '') { $where[] = 'dh.ngay_tao >= :from_date'; $params['from_date'] = $from . ' 00:00:00'; }
if ($to !== '') { $where[] = 'dh.ngay_tao < DATE_ADD(:to_date, INTERVAL 1 DAY)'; $params['to_date'] = $to; }
if ($search !== '') {
    if (preg_match('/^DH0*(\d+)$/i', $search, $match) || ctype_digit($search)) {
        $orderId = isset($match[1]) ? (int)$match[1] : (int)$search;
        $where[] = 'dh.ma_dh = :order_id';
        $params['order_id'] = $orderId;
    } else {
        $where[] = 'kh.ho_ten LIKE :customer_name';
        $params['customer_name'] = '%' . $search . '%';
    }
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$count = $pdo->prepare('SELECT COUNT(*) FROM DON_HANG dh JOIN KHACH_HANG kh ON kh.ma_kh = dh.ma_kh ' . $whereSql);
$count->execute($params);
$total = (int)$count->fetchColumn();
$perPage = 10;
$pageCount = max(1, (int)ceil($total / $perPage));
$page = min(max(1, (int)($_GET['page'] ?? 1)), $pageCount);
$offset = ($page - 1) * $perPage;
$stmt = $pdo->prepare(
    'SELECT dh.ma_dh, dh.ngay_tao, dh.ngay_hen_tra, dh.tong_tien, dh.ma_tt,
            kh.ho_ten AS ten_khach, tt.ten_trang_thai,
            COALESCE(th.trang_thai, \'chua_thanh_toan\') AS trang_thai_thanh_toan
     FROM DON_HANG dh JOIN KHACH_HANG kh ON kh.ma_kh = dh.ma_kh
     JOIN TRANG_THAI tt ON tt.ma_tt = dh.ma_tt
     LEFT JOIN THANH_TOAN th ON th.ma_dh = dh.ma_dh ' . $whereSql . '
     ORDER BY dh.ngay_tao DESC, dh.ma_dh DESC LIMIT :limit OFFSET :offset'
);
foreach ($params as $key => $value) $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll();
$statuses = $pdo->query('SELECT ma_tt, ten_trang_thai FROM TRANG_THAI ORDER BY thu_tu')->fetchAll();
$pageTitle = 'Danh sách đơn hàng';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div><h1 class="h4 mb-1">Danh sách đơn hàng</h1><div class="text-secondary small">Có <?= e($total) ?> đơn hàng</div></div>
    <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/orders/create.php"><i class="bi bi-plus-circle me-2"></i>Tạo đơn hàng</a>
</div>
<?php foreach ($errors as $message): ?><div class="alert alert-warning"><?= e($message) ?></div><?php endforeach; ?>
<form method="get" class="panel-card mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-md-4"><label class="form-label" for="q">Mã đơn hoặc tên khách</label><input class="form-control" id="q" name="q" value="<?= e($search) ?>" placeholder="DH00001 hoặc Nguyễn Văn A"></div>
        <div class="col-md-2"><label class="form-label" for="ma_tt">Trạng thái</label><select class="form-select" id="ma_tt" name="ma_tt"><option value="">Tất cả</option><?php foreach ($statuses as $status): ?><option value="<?= e($status['ma_tt']) ?>" <?= $statusFilter === (int)$status['ma_tt'] ? 'selected' : '' ?>><?= e($status['ten_trang_thai']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label" for="tu_ngay">Từ ngày tạo</label><input class="form-control" type="date" id="tu_ngay" name="tu_ngay" value="<?= e($from) ?>"></div>
        <div class="col-md-2"><label class="form-label" for="den_ngay">Đến ngày tạo</label><input class="form-control" type="date" id="den_ngay" name="den_ngay" value="<?= e($to) ?>"></div>
        <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary" type="submit">Lọc</button><a class="btn btn-light" href="<?= e(BASE_URL) ?>/admin/orders/index.php">Xóa lọc</a></div>
    </div>
</form>
<div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày tạo</th><th>Hẹn trả</th><th>Trạng thái</th><th>Thanh toán</th><th class="text-end">Tổng tiền</th><th></th></tr></thead>
    <tbody>
    <?php if (!$orders): ?><tr><td colspan="8" class="text-center text-secondary py-4">Không tìm thấy đơn hàng phù hợp.</td></tr><?php endif; ?>
    <?php foreach ($orders as $order): $late = (int)$order['ma_tt'] < 7 && strtotime($order['ngay_hen_tra']) < time(); ?>
        <tr class="<?= $late ? 'table-danger' : '' ?>">
            <td class="fw-semibold"><?= e(orderCode($order['ma_dh'])) ?><?php if ($late): ?><span class="badge text-bg-danger ms-1">Quá hạn</span><?php endif; ?></td>
            <td><?= e($order['ten_khach']) ?></td><td><?= e(formatDate($order['ngay_tao'])) ?></td><td><?= e(formatDate($order['ngay_hen_tra'])) ?></td>
            <td><span class="status-badge <?= e(statusBadgeClass($order['ten_trang_thai'])) ?>"><?= e($order['ten_trang_thai']) ?></span></td>
            <td><span class="badge <?= $order['trang_thai_thanh_toan'] === 'da_thanh_toan' ? 'text-bg-success' : 'text-bg-warning' ?>"><?= $order['trang_thai_thanh_toan'] === 'da_thanh_toan' ? 'Đã thanh toán' : 'Chưa thanh toán' ?></span></td>
            <td class="text-end text-nowrap"><?= e(formatMoney($order['tong_tien'])) ?></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/admin/orders/detail.php?id=<?= e($order['ma_dh']) ?>">Chi tiết</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php if ($pageCount > 1): ?><nav class="mt-3" aria-label="Phân trang đơn hàng"><ul class="pagination justify-content-end flex-wrap">
    <?php for ($p = 1; $p <= $pageCount; $p++): ?><li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="?<?= e(http_build_query(['q' => $search, 'ma_tt' => $statusFilter, 'tu_ngay' => $from, 'den_ngay' => $to, 'page' => $p])) ?>"><?= $p ?></a></li><?php endfor; ?>
</ul></nav><?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
