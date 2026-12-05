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
$weight = filter_input(INPUT_POST, 'khoi_luong', FILTER_VALIDATE_FLOAT);
if (!$serviceId || !$weight || $weight <= 0 || $weight > 999.99) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Vui lòng chọn dịch vụ và nhập khối lượng hợp lệ.']);
    exit;
}
$stmt = getPDO()->prepare('SELECT don_gia, don_vi_tinh FROM DICH_VU WHERE ma_dv = :id AND trang_thai = 1');
$stmt->execute(['id' => $serviceId]);
$service = $stmt->fetch();
if (!$service) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Không tìm thấy dịch vụ đang hoạt động.']);
    exit;
}
$total = round((float)$service['don_gia'] * $weight, 2);
echo json_encode(['success' => true, 'don_gia' => (float)$service['don_gia'], 'thanh_tien' => $total, 'don_vi_tinh' => $service['don_vi_tinh'], 'hien_thi' => number_format($total, 0, ',', '.') . ' ₫'], JSON_UNESCAPED_UNICODE);
