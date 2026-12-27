<?php
/** Đơn chưa giao và quá hẹn ít nhất số giờ cấu hình trong settings.json. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
requireApiRole('admin', 'nhanvien');
$settings = getShopSettings();
$hours = max(0, min(720, (int)($settings['so_gio_canh_bao_tre'] ?? 24)));
try {
    // Giá trị giờ đã bị giới hạn thành số nguyên, không thể đưa SQL vào đây.
    $sql = "SELECT dh.ma_dh, dh.ngay_hen_tra, kh.ho_ten, kh.so_dien_thoai, tt.ten_trang_thai
            FROM DON_HANG dh JOIN KHACH_HANG kh ON kh.ma_kh = dh.ma_kh
            JOIN TRANG_THAI tt ON tt.ma_tt = dh.ma_tt
            WHERE dh.ma_tt < 7 AND dh.ngay_hen_tra < DATE_SUB(NOW(), INTERVAL {$hours} HOUR)
            ORDER BY dh.ngay_hen_tra ASC";
    $stmt = getPDO()->prepare($sql);
    $stmt->execute();
    echo json_encode(['success' => true, 'so_gio_canh_bao' => $hours, 'data' => $stmt->fetchAll()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Không thể tải danh sách đơn quá hạn.'], JSON_UNESCAPED_UNICODE);
}
