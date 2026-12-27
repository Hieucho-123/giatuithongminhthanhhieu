<?php
/** Tạo đơn tại quầy, tính lại mọi mức giá từ CSDL trước khi lưu. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin', 'nhanvien');

$pdo = getPDO();
$customers = $pdo->query('SELECT ma_kh, ho_ten, so_dien_thoai FROM KHACH_HANG ORDER BY ho_ten')->fetchAll();
$services = $pdo->query('SELECT ma_dv, ten_dv, don_gia, don_vi_tinh FROM DICH_VU WHERE trang_thai = 1 ORDER BY ten_dv')->fetchAll();
$serviceMap = [];
foreach ($services as $service) $serviceMap[(int)$service['ma_dv']] = $service;

$clothingTypes = ['Quần áo', 'Chăn', 'Mền', 'Rèm', 'Khác'];
$errors = [];
$customerId = (string)($_POST['ma_kh'] ?? '');
$newCustomer = [
    'ho_ten' => trim((string)($_POST['kh_moi_ho_ten'] ?? '')),
    'so_dien_thoai' => trim((string)($_POST['kh_moi_sdt'] ?? '')),
    'dia_chi' => trim((string)($_POST['kh_moi_dia_chi'] ?? '')),
    'email' => trim((string)($_POST['kh_moi_email'] ?? '')),
];
$dueInput = (string)($_POST['ngay_hen_tra'] ?? date('Y-m-d\TH:i', strtotime('+1 day')));
$note = trim((string)($_POST['ghi_chu'] ?? ''));
$lineInputs = [];
$postedServices = is_array($_POST['ma_dv'] ?? null) ? $_POST['ma_dv'] : [];
$postedClothes = is_array($_POST['loai_do'] ?? null) ? $_POST['loai_do'] : [];
$postedWeights = is_array($_POST['khoi_luong'] ?? null) ? $_POST['khoi_luong'] : [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($postedServices as $index => $value) {
        $lineInputs[] = [
            'ma_dv' => is_scalar($value) ? (string)$value : '',
            'loai_do' => is_scalar($postedClothes[$index] ?? null) ? (string)$postedClothes[$index] : '',
            'khoi_luong' => is_scalar($postedWeights[$index] ?? null) ? (string)$postedWeights[$index] : '',
        ];
    }
} else {
    $lineInputs[] = ['ma_dv' => '', 'loai_do' => 'Quần áo', 'khoi_luong' => ''];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) $errors[] = 'Phiên làm việc đã hết hạn. Hãy tải lại trang.';
    if (count($postedServices) < 1 || count($postedServices) > 30 || count($postedServices) !== count($postedClothes) || count($postedServices) !== count($postedWeights)) {
        $errors[] = 'Đơn hàng cần từ 1 đến 30 dòng dịch vụ hợp lệ.';
    }
    $dueTimestamp = strtotime(str_replace('T', ' ', $dueInput));
    if ($dueTimestamp === false || $dueTimestamp <= time()) $errors[] = 'Ngày hẹn trả phải là thời điểm trong tương lai.';
    if (strlen($note) > 3000) $errors[] = 'Ghi chú không được vượt quá 3.000 ký tự.';

    if ($customerId === '__new__') {
        $nameLength = function_exists('mb_strlen') ? mb_strlen($newCustomer['ho_ten']) : strlen($newCustomer['ho_ten']);
        if ($nameLength < 2 || $nameLength > 120) $errors[] = 'Họ tên khách mới cần từ 2 đến 120 ký tự.';
        if (!preg_match('/^[0-9+() .-]{9,20}$/', $newCustomer['so_dien_thoai'])) $errors[] = 'Số điện thoại khách mới chưa hợp lệ.';
        if (strlen($newCustomer['dia_chi']) > 255) $errors[] = 'Địa chỉ khách mới không được quá 255 ký tự.';
        if ($newCustomer['email'] !== '' && (!filter_var($newCustomer['email'], FILTER_VALIDATE_EMAIL) || strlen($newCustomer['email']) > 150)) $errors[] = 'Email khách mới chưa hợp lệ hoặc vượt quá 150 ký tự.';
    } else {
        $customerIdValue = filter_var($customerId, FILTER_VALIDATE_INT);
        if (!$customerIdValue || $customerIdValue < 1) {
            $errors[] = 'Hãy chọn một khách hàng.';
        } else {
            $checkCustomer = $pdo->prepare('SELECT ma_kh FROM KHACH_HANG WHERE ma_kh = :id');
            $checkCustomer->execute(['id' => $customerIdValue]);
            if (!$checkCustomer->fetchColumn()) $errors[] = 'Không tìm thấy khách hàng đã chọn.';
        }
    }

    $calculatedLines = [];
    $total = 0.0;
    foreach ($lineInputs as $line) {
        $serviceId = filter_var($line['ma_dv'], FILTER_VALIDATE_INT);
        $weightText = trim($line['khoi_luong']);
        $weight = is_numeric($weightText) ? (float)$weightText : 0;
        if (!$serviceId || !isset($serviceMap[$serviceId])) {
            $errors[] = 'Mỗi dòng cần chọn dịch vụ đang hoạt động.';
            continue;
        }
        if (!in_array($line['loai_do'], $clothingTypes, true)) $errors[] = 'Loại đồ không hợp lệ.';
        if ($weight <= 0 || $weight > 999.99 || !preg_match('/^\d{1,3}(\.\d{1,2})?$/', $weightText)) {
            $errors[] = 'Khối lượng mỗi dòng phải từ 0,01 đến 999,99 kg.';
            continue;
        }
        $unitPrice = (float)$serviceMap[$serviceId]['don_gia'];
        $lineTotal = round($weight * $unitPrice, 2);
        $total = round($total + $lineTotal, 2);
        $calculatedLines[] = ['ma_dv' => $serviceId, 'loai_do' => $line['loai_do'], 'khoi_luong' => $weight, 'don_gia' => $unitPrice, 'thanh_tien' => $lineTotal];
    }
    if ($total > 9999999999.99) $errors[] = 'Tổng tiền vượt giới hạn lưu trữ.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($customerId === '__new__') {
                $insertCustomer = $pdo->prepare('INSERT INTO KHACH_HANG (ho_ten, so_dien_thoai, dia_chi, email) VALUES (:name, :phone, :address, :email)');
                $insertCustomer->execute([
                    'name' => $newCustomer['ho_ten'], 'phone' => $newCustomer['so_dien_thoai'],
                    'address' => $newCustomer['dia_chi'], 'email' => $newCustomer['email'] ?: null,
                ]);
                $customerIdValue = (int)$pdo->lastInsertId();
            }
            $statusQuery = $pdo->prepare('SELECT ma_tt FROM TRANG_THAI WHERE ten_trang_thai = :name LIMIT 1');
            $statusQuery->execute(['name' => 'Đã tiếp nhận']);
            $initialStatus = $statusQuery->fetchColumn();
            if (!$initialStatus) throw new RuntimeException('Thiếu trạng thái đơn hàng ban đầu.');

            $employeeId = currentUser()['employee_id'] ?? null;
            $insertOrder = $pdo->prepare('INSERT INTO DON_HANG (ma_kh, ma_nv, ma_tt, ngay_hen_tra, tong_tien, ghi_chu) VALUES (:customer, :employee, :status, :due, :total, :note)');
            $insertOrder->execute([
                'customer' => $customerIdValue, 'employee' => $employeeId ?: null, 'status' => $initialStatus,
                'due' => date('Y-m-d H:i:s', $dueTimestamp), 'total' => $total, 'note' => $note ?: null,
            ]);
            $orderId = (int)$pdo->lastInsertId();
            $history = $pdo->prepare('INSERT INTO LICH_SU_TRANG_THAI (ma_dh, ma_tt, ma_tk, ghi_chu) VALUES (:order_id, :status, :account_id, :note)');
            $history->execute([
                'order_id' => $orderId,
                'status' => $initialStatus,
                'account_id' => (int)(currentUser()['id'] ?? 0),
                'note' => 'Đơn được tiếp nhận.',
            ]);
            $insertLine = $pdo->prepare('INSERT INTO CHI_TIET_DON_HANG (ma_dh, ma_dv, loai_do, khoi_luong, don_gia, thanh_tien) VALUES (:order_id, :service_id, :clothing, :weight, :price, :line_total)');
            foreach ($calculatedLines as $line) {
                $insertLine->execute([
                    'order_id' => $orderId, 'service_id' => $line['ma_dv'], 'clothing' => $line['loai_do'],
                    'weight' => $line['khoi_luong'], 'price' => $line['don_gia'], 'line_total' => $line['thanh_tien'],
                ]);
            }
            $payment = $pdo->prepare("INSERT INTO THANH_TOAN (ma_dh, phuong_thuc, so_tien, trang_thai) VALUES (:order_id, 'tien_mat', :amount, 'chua_thanh_toan')");
            $payment->execute(['order_id' => $orderId, 'amount' => $total]);
            $pdo->commit();
            setFlash('success', 'Đã tạo đơn ' . orderCode($orderId) . ' với tổng tiền ' . formatMoney($total) . '.');
            redirect('admin/orders/detail.php?id=' . $orderId);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($exception->getMessage());
            $errors[] = 'Không thể lưu đơn hàng. Hãy kiểm tra dữ liệu và kết nối cơ sở dữ liệu.';
        }
    }
}

$pageTitle = 'Tạo đơn hàng';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div><h1 class="h4 mb-1">Tạo đơn hàng tại quầy</h1><div class="text-secondary small">Đơn giá được lấy lại từ danh mục dịch vụ khi lưu.</div></div>
    <a class="btn btn-outline-primary" href="<?= e(BASE_URL) ?>/admin/orders/index.php">Danh sách đơn</a>
</div>
<?php foreach ($errors as $message): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endforeach; ?>
<form id="createOrderForm" class="needs-validation order-items-form" method="post" novalidate>
    <?= csrfField() ?>
    <div class="panel-card mb-3">
        <h2 class="panel-title">Thông tin khách hàng và ngày hẹn</h2>
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label" for="customerSearch">Tìm khách hàng</label>
                <input class="form-control mb-2" id="customerSearch" type="search" placeholder="Nhập tên hoặc số điện thoại">
                <label class="form-label" for="ma_kh">Khách hàng</label>
                <select class="form-select" id="ma_kh" name="ma_kh" required>
                    <option value="">-- Chọn khách hàng --</option>
                    <?php foreach ($customers as $customer): ?><option value="<?= e($customer['ma_kh']) ?>" <?= $customerId === (string)$customer['ma_kh'] ? 'selected' : '' ?>>KH<?= e(str_pad((string)$customer['ma_kh'], 4, '0', STR_PAD_LEFT)) ?> — <?= e($customer['ho_ten']) ?> · <?= e($customer['so_dien_thoai']) ?></option><?php endforeach; ?>
                    <option value="__new__" <?= $customerId === '__new__' ? 'selected' : '' ?>>+ Thêm nhanh khách hàng mới</option>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label" for="ngay_hen_tra">Ngày hẹn trả</label><input class="form-control" type="datetime-local" id="ngay_hen_tra" name="ngay_hen_tra" min="<?= e(date('Y-m-d\TH:i')) ?>" value="<?= e($dueInput) ?>" required></div>
            <div class="col-md-3"><label class="form-label" for="ghi_chu">Ghi chú</label><input class="form-control" id="ghi_chu" name="ghi_chu" maxlength="3000" value="<?= e($note) ?>" placeholder="Yêu cầu đặc biệt"></div>
        </div>
        <div id="newCustomerFields" class="row g-3 mt-1 <?= $customerId === '__new__' ? '' : 'd-none' ?>">
            <div class="col-md-6"><label class="form-label" for="kh_moi_ho_ten">Họ tên khách mới</label><input class="form-control" id="kh_moi_ho_ten" name="kh_moi_ho_ten" maxlength="120" value="<?= e($newCustomer['ho_ten']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="kh_moi_sdt">Số điện thoại</label><input class="form-control" id="kh_moi_sdt" name="kh_moi_sdt" inputmode="tel" pattern="[0-9+() .-]{9,20}" value="<?= e($newCustomer['so_dien_thoai']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="kh_moi_dia_chi">Địa chỉ</label><input class="form-control" id="kh_moi_dia_chi" name="kh_moi_dia_chi" maxlength="255" value="<?= e($newCustomer['dia_chi']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="kh_moi_email">Email (không bắt buộc)</label><input class="form-control" type="email" id="kh_moi_email" name="kh_moi_email" maxlength="150" value="<?= e($newCustomer['email']) ?>"></div>
        </div>
    </div>

    <div class="panel-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h2 class="panel-title mb-0">Dịch vụ và khối lượng</h2><button class="btn btn-sm btn-outline-primary" id="addOrderLine" type="button"><i class="bi bi-plus-circle me-1"></i>Thêm dòng</button></div>
        <div id="orderLines" class="vstack gap-3">
            <?php foreach ($lineInputs as $line): ?><div class="order-line border rounded-3 p-3" data-order-line>
                <div class="row g-2 align-items-end">
                    <div class="col-lg-4"><label class="form-label">Dịch vụ</label><select class="form-select" name="ma_dv[]" data-service required><option value="">-- Chọn dịch vụ --</option><?php foreach ($services as $service): ?><option value="<?= e($service['ma_dv']) ?>" data-price="<?= e($service['don_gia']) ?>" <?= $line['ma_dv'] === (string)$service['ma_dv'] ? 'selected' : '' ?>><?= e($service['ten_dv']) ?> · <?= e(formatMoney($service['don_gia'])) ?>/<?= e($service['don_vi_tinh']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-lg-3"><label class="form-label">Loại đồ</label><select class="form-select" name="loai_do[]" required><?php foreach ($clothingTypes as $type): ?><option value="<?= e($type) ?>" <?= $line['loai_do'] === $type ? 'selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?></select></div>
                    <div class="col-lg-2"><label class="form-label">Khối lượng (kg)</label><input class="form-control" type="number" name="khoi_luong[]" data-weight min="0.01" max="999.99" step="0.01" value="<?= e($line['khoi_luong']) ?>" required></div>
                    <div class="col-lg-2"><label class="form-label">Thành tiền</label><div class="form-control bg-light" data-line-total aria-live="polite">—</div></div>
                    <div class="col-lg-1 text-end"><button class="btn btn-outline-danger" type="button" data-remove-line aria-label="Xóa dòng"><i class="bi bi-trash"></i></button></div>
                </div>
            </div><?php endforeach; ?>
        </div>
        <template id="orderLineTemplate"><div class="order-line border rounded-3 p-3" data-order-line><div class="row g-2 align-items-end">
            <div class="col-lg-4"><label class="form-label">Dịch vụ</label><select class="form-select" name="ma_dv[]" data-service required><option value="">-- Chọn dịch vụ --</option><?php foreach ($services as $service): ?><option value="<?= e($service['ma_dv']) ?>" data-price="<?= e($service['don_gia']) ?>"><?= e($service['ten_dv']) ?> · <?= e(formatMoney($service['don_gia'])) ?>/<?= e($service['don_vi_tinh']) ?></option><?php endforeach; ?></select></div>
            <div class="col-lg-3"><label class="form-label">Loại đồ</label><select class="form-select" name="loai_do[]" required><?php foreach ($clothingTypes as $type): ?><option value="<?= e($type) ?>" <?= $type === 'Quần áo' ? 'selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?></select></div>
            <div class="col-lg-2"><label class="form-label">Khối lượng (kg)</label><input class="form-control" type="number" name="khoi_luong[]" data-weight min="0.01" max="999.99" step="0.01" required></div>
            <div class="col-lg-2"><label class="form-label">Thành tiền</label><div class="form-control bg-light" data-line-total aria-live="polite">—</div></div>
            <div class="col-lg-1 text-end"><button class="btn btn-outline-danger" type="button" data-remove-line aria-label="Xóa dòng"><i class="bi bi-trash"></i></button></div>
        </div></div></template>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 border-top mt-4 pt-3"><div><span class="text-secondary">Tổng tiền tạm tính</span><div class="order-total" id="orderTotal" aria-live="polite">0 ₫</div></div><button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-check2-circle me-2"></i>Lưu đơn hàng</button></div>
    </div>
</form>
<script src="<?= e(BASE_URL) ?>/assets/js/orders.js"></script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
