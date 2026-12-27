<?php
/** Ghi nhận thanh toán tiền mặt/chuyển khoản/online mô phỏng theo số tiền đơn. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin', 'nhanvien');
$id = filter_var($_GET['id'] ?? $_POST['ma_dh'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { setFlash('danger', 'Mã đơn hàng không hợp lệ.'); redirect('admin/payments/index.php'); }
$pdo = getPDO();
$methods = ['tien_mat' => 'Tiền mặt', 'chuyen_khoan' => 'Chuyển khoản', 'online_mo_phong' => 'Online mô phỏng'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = (string)($_POST['phuong_thuc'] ?? '');
    if (!verifyCsrfToken() || !isset($methods[$method])) {
        setFlash('danger', 'Yêu cầu không hợp lệ. Hãy chọn phương thức thanh toán.');
        redirect('admin/payments/pay.php?id=' . $id);
    }
    try {
        $pdo->beginTransaction();
        $orderQuery = $pdo->prepare('SELECT ma_dh, tong_tien FROM DON_HANG WHERE ma_dh = :id FOR UPDATE');
        $orderQuery->execute(['id' => $id]);
        $order = $orderQuery->fetch();
        if (!$order) {
            $pdo->rollBack();
            setFlash('danger', 'Không tìm thấy đơn hàng.');
            redirect('admin/payments/index.php');
        }
        $paymentQuery = $pdo->prepare('SELECT ma_thanh_toan, trang_thai FROM THANH_TOAN WHERE ma_dh = :id FOR UPDATE');
        $paymentQuery->execute(['id' => $id]);
        $payment = $paymentQuery->fetch();
        if ($payment && $payment['trang_thai'] === 'da_thanh_toan') {
            $pdo->commit();
            setFlash('info', 'Đơn hàng này đã được thanh toán.');
            redirect('admin/payments/invoice.php?id=' . $id);
        }
        if ($payment) {
            $update = $pdo->prepare("UPDATE THANH_TOAN SET phuong_thuc = :method, so_tien = :amount, trang_thai = 'da_thanh_toan', ngay_thanh_toan = NOW() WHERE ma_thanh_toan = :payment_id");
            $update->execute(['method' => $method, 'amount' => $order['tong_tien'], 'payment_id' => $payment['ma_thanh_toan']]);
        } else {
            $insert = $pdo->prepare("INSERT INTO THANH_TOAN (ma_dh, phuong_thuc, so_tien, trang_thai, ngay_thanh_toan) VALUES (:id, :method, :amount, 'da_thanh_toan', NOW())");
            $insert->execute(['id' => $id, 'method' => $method, 'amount' => $order['tong_tien']]);
        }
        $pdo->commit();
        setFlash('success', 'Đã ghi nhận thanh toán ' . formatMoney($order['tong_tien']) . ' cho đơn ' . orderCode($id) . '.');
        redirect('admin/payments/invoice.php?id=' . $id);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($exception->getMessage());
        setFlash('danger', 'Không thể ghi nhận thanh toán lúc này.');
        redirect('admin/payments/pay.php?id=' . $id);
    }
}
$stmt = $pdo->prepare('SELECT dh.ma_dh, dh.tong_tien, kh.ho_ten, th.trang_thai AS trang_thai_thanh_toan FROM DON_HANG dh JOIN KHACH_HANG kh ON kh.ma_kh = dh.ma_kh LEFT JOIN THANH_TOAN th ON th.ma_dh = dh.ma_dh WHERE dh.ma_dh = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$order = $stmt->fetch();
if (!$order) { setFlash('danger', 'Không tìm thấy đơn hàng.'); redirect('admin/payments/index.php'); }
$pageTitle = 'Ghi nhận thanh toán';
require __DIR__ . '/../../includes/header.php';
?>
<div class="panel-card payment-confirm-card"><h1 class="h4 text-center">Ghi nhận thanh toán</h1><p class="text-secondary text-center">Thông tin số tiền lấy từ đơn hàng trong cơ sở dữ liệu.</p>
    <dl class="row mt-4"><dt class="col-6">Mã đơn</dt><dd class="col-6 text-end"><?= e(orderCode($id)) ?></dd><dt class="col-6">Khách hàng</dt><dd class="col-6 text-end"><?= e($order['ho_ten']) ?></dd><dt class="col-6">Số tiền</dt><dd class="col-6 text-end fw-bold fs-5"><?= e(formatMoney($order['tong_tien'])) ?></dd></dl>
    <?php if ($order['trang_thai_thanh_toan'] === 'da_thanh_toan'): ?><div class="alert alert-success">Đơn hàng này đã được thanh toán.</div><a class="btn btn-outline-primary w-100" href="<?= e(BASE_URL) ?>/admin/payments/invoice.php?id=<?= e($id) ?>">Mở hóa đơn</a><?php else: ?>
    <form method="post" onsubmit="return confirm('Xác nhận ghi nhận thanh toán?')"><?= csrfField() ?><input type="hidden" name="ma_dh" value="<?= e($id) ?>"><label class="form-label" for="phuong_thuc">Phương thức</label><select class="form-select mb-3" name="phuong_thuc" id="phuong_thuc" required><?php foreach ($methods as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select><button class="btn btn-primary w-100" type="submit">Xác nhận đã thanh toán</button></form>
    <?php endif; ?><a class="d-block text-center mt-3" href="<?= e(BASE_URL) ?>/admin/payments/index.php">Quay lại danh sách</a>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
