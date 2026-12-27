<?php
/** Khách tự đặt dịch vụ, giá và tổng đơn luôn được tính lại từ CSDL. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('khachhang');
$customerId = (int)(currentUser()['customer_id'] ?? 0);
if ($customerId < 1) { setFlash('danger', 'Tài khoản chưa được liên kết với hồ sơ khách hàng.'); redirect('customer/dashboard.php'); }
$pdo = getPDO();
$customerCheck = $pdo->prepare('SELECT ma_kh FROM KHACH_HANG WHERE ma_kh = :id');
$customerCheck->execute(['id' => $customerId]);
if (!$customerCheck->fetchColumn()) { setFlash('danger', 'Không tìm thấy hồ sơ khách hàng của bạn.'); redirect('customer/dashboard.php'); }
$services = $pdo->query('SELECT ma_dv, ten_dv, don_gia, don_vi_tinh FROM DICH_VU WHERE trang_thai = 1 ORDER BY ten_dv')->fetchAll();
$serviceMap = [];
foreach ($services as $service) $serviceMap[(int)$service['ma_dv']] = $service;
$clothingTypes = ['Quần áo', 'Chăn', 'Mền', 'Rèm', 'Khác'];
$dueInput = (string)($_POST['ngay_hen_tra'] ?? date('Y-m-d\TH:i', strtotime('+1 day')));
$note = trim((string)($_POST['ghi_chu'] ?? ''));
$errors = [];
$postedServices = is_array($_POST['ma_dv'] ?? null) ? $_POST['ma_dv'] : [];
$postedClothes = is_array($_POST['loai_do'] ?? null) ? $_POST['loai_do'] : [];
$postedWeights = is_array($_POST['khoi_luong'] ?? null) ? $_POST['khoi_luong'] : [];
$lines = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($postedServices as $index => $value) {
        $lines[] = [
            'ma_dv' => is_scalar($value) ? (string)$value : '',
            'loai_do' => is_scalar($postedClothes[$index] ?? null) ? (string)$postedClothes[$index] : '',
            'khoi_luong' => is_scalar($postedWeights[$index] ?? null) ? (string)$postedWeights[$index] : '',
        ];
    }
} else {
    $lines[] = ['ma_dv' => '', 'loai_do' => 'Quần áo', 'khoi_luong' => ''];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) $errors[] = 'Phiên làm việc đã hết hạn. Hãy tải lại trang.';
    if (count($postedServices) < 1 || count($postedServices) > 30 || count($postedServices) !== count($postedClothes) || count($postedServices) !== count($postedWeights)) $errors[] = 'Đơn hàng cần từ 1 đến 30 dòng dịch vụ hợp lệ.';
    $dueTimestamp = strtotime(str_replace('T', ' ', $dueInput));
    if ($dueTimestamp === false || $dueTimestamp <= time()) $errors[] = 'Ngày hẹn trả phải là thời điểm trong tương lai.';
    if (strlen($note) > 3000) $errors[] = 'Ghi chú không được vượt quá 3.000 ký tự.';

    $calculatedLines = [];
    $total = 0.0;
    foreach ($lines as $line) {
        $serviceId = filter_var($line['ma_dv'], FILTER_VALIDATE_INT);
        $weightText = trim($line['khoi_luong']);
        $weight = is_numeric($weightText) ? (float)$weightText : 0;
        if (!$serviceId || !isset($serviceMap[$serviceId])) { $errors[] = 'Hãy chọn dịch vụ đang hoạt động cho mỗi dòng.'; continue; }
        if (!in_array($line['loai_do'], $clothingTypes, true)) $errors[] = 'Loại đồ không hợp lệ.';
        if ($weight <= 0 || $weight > 999.99 || !preg_match('/^\d{1,3}(\.\d{1,2})?$/', $weightText)) { $errors[] = 'Khối lượng mỗi dòng phải từ 0,01 đến 999,99 kg.'; continue; }
        $price = (float)$serviceMap[$serviceId]['don_gia'];
        $lineTotal = round($weight * $price, 2);
        $total = round($total + $lineTotal, 2);
        $calculatedLines[] = ['ma_dv' => $serviceId, 'loai_do' => $line['loai_do'], 'khoi_luong' => $weight, 'don_gia' => $price, 'thanh_tien' => $lineTotal];
    }
    if ($total > 9999999999.99) $errors[] = 'Tổng tiền vượt giới hạn lưu trữ.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $statusQuery = $pdo->prepare('SELECT ma_tt FROM TRANG_THAI WHERE ten_trang_thai = :name LIMIT 1');
            $statusQuery->execute(['name' => 'Đã tiếp nhận']);
            $initialStatus = $statusQuery->fetchColumn();
            if (!$initialStatus) throw new RuntimeException('Thiếu trạng thái đơn hàng ban đầu.');
            $insertOrder = $pdo->prepare('INSERT INTO DON_HANG (ma_kh, ma_nv, ma_tt, ngay_hen_tra, tong_tien, ghi_chu) VALUES (:customer, NULL, :status, :due, :total, :note)');
            $insertOrder->execute(['customer' => $customerId, 'status' => $initialStatus, 'due' => date('Y-m-d H:i:s', $dueTimestamp), 'total' => $total, 'note' => $note ?: null]);
            $orderId = (int)$pdo->lastInsertId();
            $history = $pdo->prepare('INSERT INTO LICH_SU_TRANG_THAI (ma_dh, ma_tt, ma_tk, ghi_chu) VALUES (:order_id, :status, :account_id, :note)');
            $history->execute([
                'order_id' => $orderId,
                'status' => $initialStatus,
                'account_id' => (int)(currentUser()['id'] ?? 0),
                'note' => 'Đơn được khách hàng tạo trên website.',
            ]);
            $insertLine = $pdo->prepare('INSERT INTO CHI_TIET_DON_HANG (ma_dh, ma_dv, loai_do, khoi_luong, don_gia, thanh_tien) VALUES (:order_id, :service_id, :clothing, :weight, :price, :line_total)');
            foreach ($calculatedLines as $line) {
                $insertLine->execute(['order_id' => $orderId, 'service_id' => $line['ma_dv'], 'clothing' => $line['loai_do'], 'weight' => $line['khoi_luong'], 'price' => $line['don_gia'], 'line_total' => $line['thanh_tien']]);
            }
            $payment = $pdo->prepare("INSERT INTO THANH_TOAN (ma_dh, phuong_thuc, so_tien, trang_thai) VALUES (:order_id, 'online_mo_phong', :amount, 'chua_thanh_toan')");
            $payment->execute(['order_id' => $orderId, 'amount' => $total]);
            $pdo->commit();
            setFlash('success', 'Đã tiếp nhận đơn ' . orderCode($orderId) . '. Tiệm sẽ cập nhật tiến độ cho bạn.');
            redirect('customer/track-order.php?id=' . $orderId);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($exception->getMessage());
            $errors[] = 'Không thể gửi đơn hàng lúc này. Vui lòng thử lại.';
        }
    }
}
$pageTitle = 'Đặt đơn giặt ủi';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center gap-2 mb-3"><div><h1 class="h4 mb-1">Đặt đơn giặt ủi</h1><p class="text-secondary mb-0">Chọn dịch vụ và nhập khối lượng ước tính.</p></div><a class="btn btn-outline-primary" href="<?= e(BASE_URL) ?>/customer/my-orders.php">Đơn của tôi</a></div>
<?php foreach ($errors as $message): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endforeach; ?>
<?php if (!$services): ?><div class="alert alert-warning">Hiện chưa có dịch vụ nào đang mở để đặt hàng.</div><?php else: ?>
<form class="needs-validation order-items-form" method="post" novalidate>
    <?= csrfField() ?>
    <div class="panel-card mb-3"><div class="row g-3"><div class="col-md-4"><label class="form-label" for="ngay_hen_tra">Ngày hẹn trả</label><input class="form-control" type="datetime-local" id="ngay_hen_tra" name="ngay_hen_tra" min="<?= e(date('Y-m-d\TH:i')) ?>" value="<?= e($dueInput) ?>" required></div><div class="col-md-8"><label class="form-label" for="ghi_chu">Ghi chú cho tiệm</label><input class="form-control" id="ghi_chu" name="ghi_chu" maxlength="3000" value="<?= e($note) ?>" placeholder="Ví dụ: đồ dễ phai màu, xin giặt riêng"></div></div></div>
    <div class="panel-card"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h2 class="panel-title mb-0">Dịch vụ cần đặt</h2><button class="btn btn-sm btn-outline-primary" id="addOrderLine" type="button"><i class="bi bi-plus-circle me-1"></i>Thêm dịch vụ</button></div>
        <div id="serviceSuggestion" class="alert alert-primary service-suggestion d-none" role="status"><span id="serviceSuggestionText"></span><button class="btn btn-sm btn-outline-primary" id="applyServiceSuggestion" type="button">Chọn dịch vụ này</button></div>
        <div id="orderLines" class="vstack gap-3">
            <?php foreach ($lines as $line): ?><div class="order-line border rounded-3 p-3" data-order-line><div class="row g-2 align-items-end">
                <div class="col-lg-4"><label class="form-label">Dịch vụ</label><select class="form-select" name="ma_dv[]" data-service required><option value="">-- Chọn dịch vụ --</option><?php foreach ($services as $service): ?><option value="<?= e($service['ma_dv']) ?>" data-price="<?= e($service['don_gia']) ?>" <?= $line['ma_dv'] === (string)$service['ma_dv'] ? 'selected' : '' ?>><?= e($service['ten_dv']) ?> · <?= e(formatMoney($service['don_gia'])) ?>/<?= e($service['don_vi_tinh']) ?></option><?php endforeach; ?></select></div>
                <div class="col-lg-3"><label class="form-label">Loại đồ</label><select class="form-select" name="loai_do[]" required><?php foreach ($clothingTypes as $type): ?><option value="<?= e($type) ?>" <?= $line['loai_do'] === $type ? 'selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?></select></div>
                <div class="col-lg-2"><label class="form-label">Khối lượng (kg)</label><input class="form-control" type="number" name="khoi_luong[]" data-weight min="0.01" max="999.99" step="0.01" value="<?= e($line['khoi_luong']) ?>" required></div>
                <div class="col-lg-2"><label class="form-label">Thành tiền</label><div class="form-control bg-light" data-line-total aria-live="polite">—</div></div>
                <div class="col-lg-1 text-end"><button class="btn btn-outline-danger" type="button" data-remove-line aria-label="Xóa dòng"><i class="bi bi-trash"></i></button></div>
            </div></div><?php endforeach; ?>
        </div>
        <template id="orderLineTemplate"><div class="order-line border rounded-3 p-3" data-order-line><div class="row g-2 align-items-end">
            <div class="col-lg-4"><label class="form-label">Dịch vụ</label><select class="form-select" name="ma_dv[]" data-service required><option value="">-- Chọn dịch vụ --</option><?php foreach ($services as $service): ?><option value="<?= e($service['ma_dv']) ?>" data-price="<?= e($service['don_gia']) ?>"><?= e($service['ten_dv']) ?> · <?= e(formatMoney($service['don_gia'])) ?>/<?= e($service['don_vi_tinh']) ?></option><?php endforeach; ?></select></div>
            <div class="col-lg-3"><label class="form-label">Loại đồ</label><select class="form-select" name="loai_do[]" required><?php foreach ($clothingTypes as $type): ?><option value="<?= e($type) ?>" <?= $type === 'Quần áo' ? 'selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?></select></div>
            <div class="col-lg-2"><label class="form-label">Khối lượng (kg)</label><input class="form-control" type="number" name="khoi_luong[]" data-weight min="0.01" max="999.99" step="0.01" required></div>
            <div class="col-lg-2"><label class="form-label">Thành tiền</label><div class="form-control bg-light" data-line-total aria-live="polite">—</div></div>
            <div class="col-lg-1 text-end"><button class="btn btn-outline-danger" type="button" data-remove-line aria-label="Xóa dòng"><i class="bi bi-trash"></i></button></div>
        </div></div></template>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 border-top mt-4 pt-3"><div><span class="text-secondary">Tổng tạm tính</span><div class="order-total" id="orderTotal" aria-live="polite">0 ₫</div></div><button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-send me-2"></i>Gửi yêu cầu đặt đơn</button></div>
    </div>
</form>
<?php endif; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/orders.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
