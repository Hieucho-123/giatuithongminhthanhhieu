<?php
/** Hàm tạo khoảng thời gian và số liệu dùng chung cho màn hình báo cáo/CSV. */
require_once __DIR__ . '/functions.php';

/** Chuẩn hóa bộ lọc ngày, tháng hoặc năm thành khoảng [bắt đầu, kết thúc). */
function reportRange(array $input): array
{
    $type = (string)($input['ky'] ?? 'thang');
    if (!in_array($type, ['ngay', 'thang', 'nam'], true)) $type = 'thang';
    $today = new DateTimeImmutable('today');
    $value = trim((string)($input['gia_tri'] ?? ''));
    if ($value === '') {
        $value = match ($type) {
            'ngay' => $today->format('Y-m-d'),
            'nam' => $today->format('Y'),
            default => $today->format('Y-m'),
        };
    }
    $error = '';

    if ($type === 'ngay') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            $date = $today;
            $error = 'Ngày báo cáo không hợp lệ. Đã hiển thị ngày hiện tại.';
        }
        $start = $date;
        $end = $start->modify('+1 day');
        $label = $start->format('d/m/Y');
        $granularity = 'day';
        $value = $start->format('Y-m-d');
    } elseif ($type === 'nam') {
        $year = filter_var($value, FILTER_VALIDATE_INT);
        if (!$year || $year < 2000 || $year > 2100) {
            $year = (int)$today->format('Y');
            $error = 'Năm báo cáo không hợp lệ. Đã hiển thị năm hiện tại.';
        }
        $start = new DateTimeImmutable(sprintf('%04d-01-01', $year));
        $end = $start->modify('+1 year');
        $label = (string)$year;
        $granularity = 'month';
        $value = (string)$year;
    } else {
        $date = DateTimeImmutable::createFromFormat('!Y-m', $value);
        if (!$date || $date->format('Y-m') !== $value) {
            $date = $today->modify('first day of this month');
            $error = 'Tháng báo cáo không hợp lệ. Đã hiển thị tháng hiện tại.';
        }
        $start = $date->modify('first day of this month');
        $end = $start->modify('+1 month');
        $label = $start->format('m/Y');
        $granularity = 'day';
        $value = $start->format('Y-m');
    }

    return [
        'type' => $type,
        'value' => $value,
        'start' => $start->format('Y-m-d') . ' 00:00:00',
        'end' => $end->format('Y-m-d') . ' 00:00:00',
        'label' => $label,
        'granularity' => $granularity,
        'error' => $error,
    ];
}

/** Lấy doanh thu, đơn hàng, khách mới/quay lại, dịch vụ phổ biến và chuỗi doanh thu. */
function loadReportData(PDO $pdo, array $range): array
{
    $revenueQuery = $pdo->prepare("SELECT COALESCE(SUM(so_tien), 0) FROM THANH_TOAN WHERE trang_thai = 'da_thanh_toan' AND ngay_thanh_toan >= :start_date AND ngay_thanh_toan < :end_date");
    $revenueQuery->execute(['start_date' => $range['start'], 'end_date' => $range['end']]);
    $revenue = (float)$revenueQuery->fetchColumn();

    $orderQuery = $pdo->prepare('SELECT COUNT(*) FROM DON_HANG WHERE ngay_tao >= :start_date AND ngay_tao < :end_date');
    $orderQuery->execute(['start_date' => $range['start'], 'end_date' => $range['end']]);
    $orderCount = (int)$orderQuery->fetchColumn();

    $newCustomerQuery = $pdo->prepare('SELECT COUNT(*) FROM KHACH_HANG WHERE ngay_tao >= :start_date AND ngay_tao < :end_date');
    $newCustomerQuery->execute(['start_date' => $range['start'], 'end_date' => $range['end']]);
    $newCustomers = (int)$newCustomerQuery->fetchColumn();

    $returningQuery = $pdo->prepare(
        'SELECT COUNT(DISTINCT don_moi.ma_kh) FROM DON_HANG don_moi
         WHERE don_moi.ngay_tao >= :new_start AND don_moi.ngay_tao < :new_end
           AND EXISTS (SELECT 1 FROM DON_HANG don_cu WHERE don_cu.ma_kh = don_moi.ma_kh AND don_cu.ngay_tao < :old_start)'
    );
    $returningQuery->execute(['new_start' => $range['start'], 'new_end' => $range['end'], 'old_start' => $range['start']]);
    $returningCustomers = (int)$returningQuery->fetchColumn();

    $serviceQuery = $pdo->prepare(
        'SELECT dv.ma_dv, dv.ten_dv, COUNT(ct.ma_ctdh) AS so_lan_dung,
                COALESCE(SUM(ct.khoi_luong), 0) AS tong_khoi_luong,
                COALESCE(SUM(ct.thanh_tien), 0) AS doanh_thu
         FROM CHI_TIET_DON_HANG ct JOIN DICH_VU dv ON dv.ma_dv = ct.ma_dv
         JOIN DON_HANG dh ON dh.ma_dh = ct.ma_dh
         WHERE dh.ngay_tao >= :start_date AND dh.ngay_tao < :end_date
         GROUP BY dv.ma_dv, dv.ten_dv ORDER BY so_lan_dung DESC, tong_khoi_luong DESC, dv.ten_dv LIMIT 10'
    );
    $serviceQuery->execute(['start_date' => $range['start'], 'end_date' => $range['end']]);
    $topServices = $serviceQuery->fetchAll();

    $periodExpression = $range['granularity'] === 'month'
        ? "DATE_FORMAT(th.ngay_thanh_toan, '%Y-%m')"
        : 'DATE(th.ngay_thanh_toan)';
    $trendQuery = $pdo->prepare(
        "SELECT {$periodExpression} AS ky, SUM(th.so_tien) AS doanh_thu
         FROM THANH_TOAN th
         WHERE th.trang_thai = 'da_thanh_toan' AND th.ngay_thanh_toan >= :start_date AND th.ngay_thanh_toan < :end_date
         GROUP BY ky ORDER BY ky"
    );
    $trendQuery->execute(['start_date' => $range['start'], 'end_date' => $range['end']]);
    $trendMap = [];
    foreach ($trendQuery->fetchAll() as $row) $trendMap[(string)$row['ky']] = (float)$row['doanh_thu'];
    $trend = [];
    $date = new DateTimeImmutable(substr($range['start'], 0, 10));
    $endDate = new DateTimeImmutable(substr($range['end'], 0, 10));
    $step = $range['granularity'] === 'month' ? '+1 month' : '+1 day';
    for (; $date < $endDate; $date = $date->modify($step)) {
        $key = $range['granularity'] === 'month' ? $date->format('Y-m') : $date->format('Y-m-d');
        $trend[] = ['ky' => $key, 'doanh_thu' => $trendMap[$key] ?? 0];
    }

    return [
        'revenue' => $revenue,
        'orders' => $orderCount,
        'new_customers' => $newCustomers,
        'returning_customers' => $returningCustomers,
        'top_services' => $topServices,
        'trend' => $trend,
    ];
}
