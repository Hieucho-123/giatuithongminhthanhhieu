<?php
/** Trả dữ liệu biểu đồ: doanh thu bảy ngày và số đơn theo trạng thái. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
requireApiRole('admin', 'nhanvien');

try {
    $pdo = getPDO();
    $today = new DateTimeImmutable('today');
    $start = $today->modify('-6 days');
    $end = $today->modify('+1 day');
    $revenueQuery = $pdo->prepare("SELECT DATE(ngay_thanh_toan) AS ngay, SUM(so_tien) AS doanh_thu FROM THANH_TOAN WHERE trang_thai = 'da_thanh_toan' AND ngay_thanh_toan >= :start_date AND ngay_thanh_toan < :end_date GROUP BY DATE(ngay_thanh_toan)");
    $revenueQuery->execute(['start_date' => $start->format('Y-m-d') . ' 00:00:00', 'end_date' => $end->format('Y-m-d') . ' 00:00:00']);
    $revenueMap = [];
    foreach ($revenueQuery->fetchAll() as $row) $revenueMap[(string)$row['ngay']] = (float)$row['doanh_thu'];
    $revenueDays = [];
    for ($day = $start; $day < $end; $day = $day->modify('+1 day')) {
        $key = $day->format('Y-m-d');
        $revenueDays[] = ['ngay' => $key, 'nhan' => $day->format('d/m'), 'doanh_thu' => $revenueMap[$key] ?? 0];
    }
    $statusQuery = $pdo->query('SELECT tt.ma_tt, tt.ten_trang_thai, COUNT(dh.ma_dh) AS so_don FROM TRANG_THAI tt LEFT JOIN DON_HANG dh ON dh.ma_tt = tt.ma_tt GROUP BY tt.ma_tt, tt.ten_trang_thai, tt.thu_tu ORDER BY tt.thu_tu');
    echo json_encode(['success' => true, 'doanh_thu_7_ngay' => $revenueDays, 'don_theo_trang_thai' => $statusQuery->fetchAll()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Không thể tải số liệu biểu đồ.'], JSON_UNESCAPED_UNICODE);
}
