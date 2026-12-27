<?php
/** Khách xác nhận thanh toán mô phỏng, luôn kiểm tra đơn thuộc chính mình. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('khachhang');
$customerId = (int)(currentUser()['customer_id'] ?? 0);
$id = filter_var($_GET['id'] ?? $_POST['ma_dh'] ?? null, FILTER_VALIDATE_INT);
if ($customerId < 1 || !$id || $id < 1) { setFlash('danger', 'Mã đơn hàng không hợp lệ.'); redirect('customer/my-orders.php'); }
$pdo = getPDO();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) { setFlash('danger', 'Phiên làm việc đã hết hạn. Hãy thử lại.'); redirect('customer/pay.php?id=' . $id); }
    try {
        $pdo->beginTransaction();
        $orderQuery = $pdo->prepare('SELECT ma_dh, tong_tien FROM DON_HANG WHERE ma_dh = :id AND ma_kh = :customer_id FOR UPDATE');
        $orderQuery->execute(['id' => $id, 'customer_id' => $customerId]);
        $order = $orderQuery->fetch();
        if (!$order) {
            $pdo->rollBack();
            setFlash('danger', 'Không tìm thấy đơn hàng của bạn.');
            redirect('customer/my-orders.php');
        }
        $paymentQuery = $pdo->prepare('SELECT ma_thanh_toan, trang_thai FROM THANH_TOAN WHERE ma_dh = :id FOR UPDATE');
        $paymentQuery->execute(['id' => $id]);
        $payment = $paymentQuery->fetch();
        if ($payment && $payment['trang_thai'] === 'da_thanh_toan') {
            $pdo->commit();
            setFlash('info', 'Đơn này đã được thanh toán trước đó.');
            redirect('customer/track-order.php?id=' . $id);
        }
        if ($payment) {
            $update = $pdo->prepare("UPDATE THANH_TOAN SET phuong_thuc = 'online_mo_phong', so_tien = :amount, trang_thai = 'da_thanh_toan', ngay_thanh_toan = NOW() WHERE ma_thanh_toan = :payment_id");
            $update->execute(['amount' => $order['tong_tien'], 'payment_id' => $payment['ma_thanh_toan']]);
        } else {
            $insert = $pdo->prepare("INSERT INTO THANH_TOAN (ma_dh, phuong_thuc, so_tien, trang_thai, ngay_thanh_toan) VALUES (:id, 'online_mo_phong', :amount, 'da_thanh_toan', NOW())");
            $insert->execute(['id' => $id, 'amount' => $order['tong_tien']]);
        }
        $pdo->commit();
        setFlash('success', 'Thanh toán mô phỏng thành công cho đơn ' . orderCode($id) . '.');
        redirect('customer/track-order.php?id=' . $id);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($exception->getMessage());
        setFlash('danger', 'Không thể ghi nhận thanh toán. Vui lòng thử lại.');
        redirect('customer/pay.php?id=' . $id);
    }
}
$stmt = $pdo->prepare('SELECT dh.ma_dh, dh.tong_tien, dh.ma_tt, tt.ten_trang_thai, th.trang_thai AS trang_thai_thanh_toan FROM DON_HANG dh JOIN TRANG_THAI tt ON tt.ma_tt = dh.ma_tt LEFT JOIN THANH_TOAN th ON th.ma_dh = dh.ma_dh WHERE dh.ma_dh = :id AND dh.ma_kh = :customer_id LIMIT 1');
$stmt->execute(['id' => $id, 'customer_id' => $customerId]);
$order = $stmt->fetch();
if (!$order) { setFlash('danger', 'Không tìm thấy đơn hàng của bạn.'); redirect('customer/my-orders.php'); }
$pageTitle = 'Thanh toán ' . orderCode($id);
require __DIR__ . '/../includes/header.php';
?>
<div class="panel-card payment-confirm-card"><div class="payment-icon"><i class="bi bi-shield-check"></i></div><h1 class="h4 text-center">Thanh toán trực tuyến mô phỏng</h1><p class="text-secondary text-center">Đây là mô phỏng phục vụ bài tập, không kết nối ngân hàng và không thu tiền thật.</p>
    <dl class="row mt-4"><dt class="col-6">Mã đơn</dt><dd class="col-6 text-end"><?= e(orderCode($id)) ?></dd><dt class="col-6">Trạng thái đơn</dt><dd class="col-6 text-end"><?= e($order['ten_trang_thai']) ?></dd><dt class="col-6">Số tiền</dt><dd class="col-6 text-end fw-bold fs-5"><?= e(formatMoney($order['tong_tien'])) ?></dd></dl>
    <?php if ($order['trang_thai_thanh_toan'] === 'da_thanh_toan'): ?><div class="alert alert-success">Đơn hàng này đã được thanh toán.</div><a class="btn btn-outline-primary w-100" href="<?= e(BASE_URL) ?>/customer/track-order.php?id=<?= e($id) ?>">Quay lại theo dõi đơn</a><?php else: ?>
    <form method="post" onsubmit="return confirm('Xác nhận thanh toán mô phỏng cho đơn này?')"><?= csrfField() ?><input type="hidden" name="ma_dh" value="<?= e($id) ?>"><button class="btn btn-primary w-100" type="submit">Xác nhận đã thanh toán</button></form>
    <?php endif; ?><a class="d-block text-center mt-3" href="<?= e(BASE_URL) ?>/customer/my-orders.php">Quay lại đơn của tôi</a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
