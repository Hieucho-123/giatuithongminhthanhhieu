<?php
/** Xuất số liệu báo cáo thành CSV UTF-8 có BOM cho Excel. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/report-functions.php';
requireRole('admin');
$range = reportRange($_GET);
$report = loadReportData(getPDO(), $range);
$filename = 'bao-cao-' . $range['type'] . '-' . preg_replace('/[^0-9-]/', '', $range['value']) . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');
$output = fopen('php://output', 'wb');
if ($output === false) exit;
fwrite($output, "\xEF\xBB\xBF");
$writeRow = static function (array $cells) use ($output): void {
    // Tạo dòng trống tường minh để tương thích với các phiên bản PHP khác nhau.
    if ($cells === []) {
        fwrite($output, "\r\n");
        return;
    }
    foreach ($cells as &$cell) {
        $cell = (string)$cell;
        if (preg_match('/^\s*[=+\-@]/u', $cell)) $cell = "'" . $cell;
    }
    unset($cell);
    fputcsv($output, $cells);
};
$writeRow(['Loại dữ liệu', 'Thời gian hoặc dịch vụ', 'Giá trị', 'Ghi chú']);
$writeRow(['Kỳ báo cáo', $range['label'], '', '']);
$writeRow(['Tổng doanh thu đã thu', '', number_format($report['revenue'], 0, '.', ''), 'Tính theo ngày thanh toán']);
$writeRow(['Số đơn hàng', '', $report['orders'], 'Tính theo ngày tạo đơn']);
$writeRow(['Khách hàng mới', '', $report['new_customers'], 'Hồ sơ tạo trong kỳ']);
$writeRow(['Khách quay lại', '', $report['returning_customers'], 'Có đơn trong kỳ và từng đặt đơn trước kỳ']);

$writeRow([]);
$writeRow(['Doanh thu theo kỳ', 'Doanh thu (VND)', '', '']);
foreach ($report['trend'] as $row) $writeRow([$row['ky'], number_format((float)$row['doanh_thu'], 0, '.', ''), '', '']);

$writeRow([]);
$writeRow(['Dịch vụ được dùng nhiều', 'Số lượt', 'Khối lượng', 'Doanh thu (VND)']);
foreach ($report['top_services'] as $service) {
    $writeRow([$service['ten_dv'], $service['so_lan_dung'], number_format((float)$service['tong_khoi_luong'], 2, '.', ''), number_format((float)$service['doanh_thu'], 0, '.', '')]);
}
fclose($output);
