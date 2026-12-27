<?php
/** Tính tạm thành tiền cho một dịch vụ và khối lượng qua AJAX. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
requireApiRole('admin', 'nhanvien', 'khachhang');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Yêu cầu không hợp lệ.']);
    exit;
}
$serviceId = filter_input(INPUT_POST, 'ma_dv', FILTER_VALIDATE_INT);
$weightRaw = $_POST['khoi_luong'] ?? null;
$weightText = is_scalar($weightRaw) ? trim((string)$weightRaw) : '';
$weight = filter_var($weightText, FILTER_VALIDATE_FLOAT);
if (!$serviceId || $weight === false || $weight <= 0 || $weight > 999.99 || !preg_match('/^\d{1,3}(\.\d{1,2})?$/', $weightText)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Vui lòng chọn dịch vụ và nhập khối lượng hợp lệ.']);
    exit;
}
try {
    $stmt = getPDO()->prepare('SELECT don_gia, don_vi_tinh FROM DICH_VU WHERE ma_dv = :id AND trang_thai = 1');
    $stmt->execute(['id' => $serviceId]);
    $service = $stmt->fetch();
    if (!$service) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy dịch vụ đang hoạt động.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $total = round((float)$service['don_gia'] * $weight, 2);
    echo json_encode(['success' => true, 'don_gia' => (float)$service['don_gia'], 'thanh_tien' => $total, 'don_vi_tinh' => $service['don_vi_tinh'], 'hien_thi' => number_format($total, 0, ',', '.') . ' ₫'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Không thể tính giá lúc này.'], JSON_UNESCAPED_UNICODE);
}
