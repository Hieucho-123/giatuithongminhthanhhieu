<?php
/** Báo cáo doanh thu và hoạt động theo ngày, tháng hoặc năm. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/report-functions.php';
requireRole('admin');
$pdo = getPDO();
$range = reportRange($_GET);
$report = loadReportData($pdo, $range);
$trendMap = [];
foreach ($report['trend'] as $row) $trendMap[(string)$row['ky']] = (float)$row['doanh_thu'];
$chartLabels = [];
$chartValues = [];
$rangeStart = new DateTimeImmutable(substr($range['start'], 0, 10));
$rangeEnd = new DateTimeImmutable(substr($range['end'], 0, 10));
$step = $range['granularity'] === 'month' ? '+1 month' : '+1 day';
for ($date = $rangeStart; $date < $rangeEnd; $date = $date->modify($step)) {
    $key = $range['granularity'] === 'month' ? $date->format('Y-m') : $date->format('Y-m-d');
    $chartLabels[] = $range['granularity'] === 'month' ? $date->format('m/Y') : $date->format('d/m');
    $chartValues[] = $trendMap[$key] ?? 0;
}
$inputType = ['ngay' => 'date', 'thang' => 'month', 'nam' => 'number'][$range['type']];
$inputLabel = ['ngay' => 'Ngày', 'thang' => 'Tháng', 'nam' => 'Năm'][$range['type']];
$exportQuery = http_build_query(['ky' => $range['type'], 'gia_tri' => $range['value']]);
$pageTitle = 'Báo cáo';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h1 class="h4 mb-1">Báo cáo hoạt động</h1><p class="text-secondary mb-0">Thống kê theo ngày tạo đơn và ngày ghi nhận thanh toán.</p></div><a class="btn btn-outline-primary" href="<?= e(BASE_URL) ?>/admin/reports/export.php?<?= e($exportQuery) ?>"><i class="bi bi-filetype-csv me-2"></i>Xuất CSV</a></div>
<?php if ($range['error'] !== ''): ?><div class="alert alert-warning"><?= e($range['error']) ?></div><?php endif; ?>
<form method="get" class="panel-card mb-3"><div class="row g-3 align-items-end"><div class="col-sm-5 col-md-3"><label class="form-label" for="ky">Thống kê theo</label><select class="form-select" id="ky" name="ky"><option value="ngay" <?= $range['type'] === 'ngay' ? 'selected' : '' ?>>Ngày</option><option value="thang" <?= $range['type'] === 'thang' ? 'selected' : '' ?>>Tháng</option><option value="nam" <?= $range['type'] === 'nam' ? 'selected' : '' ?>>Năm</option></select></div><div class="col-sm-5 col-md-3"><label class="form-label" for="gia_tri" id="reportValueLabel"><?= e($inputLabel) ?></label><input class="form-control" id="gia_tri" name="gia_tri" type="<?= e($inputType) ?>" value="<?= e($range['value']) ?>" <?= $range['type'] === 'nam' ? 'min="2000" max="2100" step="1"' : '' ?> required></div><div class="col-auto"><button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Lọc báo cáo</button></div><div class="col-auto"><span class="text-secondary small">Khoảng: <?= e($range['label']) ?></span></div></div></form>
<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon green"><i class="bi bi-cash-coin"></i></div><div><span>Doanh thu đã thu</span><strong class="money-value"><?= e(formatMoney($report['revenue'])) ?></strong></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon blue"><i class="bi bi-bag-check"></i></div><div><span>Số đơn tạo trong kỳ</span><strong><?= e($report['orders']) ?></strong></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon orange"><i class="bi bi-person-plus"></i></div><div><span>Khách hàng mới</span><strong><?= e($report['new_customers']) ?></strong></div></div></div>
    <div class="col-12 col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon purple"><i class="bi bi-person-check"></i></div><div><span>Khách quay lại đặt đơn</span><strong><?= e($report['returning_customers']) ?></strong></div></div></div>
</div>
<div class="panel-card mb-3"><h2 class="panel-title">Doanh thu theo <?= e($range['granularity'] === 'month' ? 'tháng' : 'ngày') ?></h2><div class="chart-box"><canvas id="reportRevenueChart" aria-label="Biểu đồ doanh thu theo kỳ"></canvas></div></div>
<script>window.REPORT_CHART_DATA = <?= json_encode(['labels' => $chartLabels, 'values' => $chartValues], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<div class="row g-3">
    <div class="col-xl-7"><div class="panel-card h-100"><h2 class="panel-title">Doanh thu từng kỳ</h2><div class="table-responsive"><table class="table table-hover"><thead><tr><th><?= $range['granularity'] === 'month' ? 'Tháng' : 'Ngày' ?></th><th class="text-end">Doanh thu đã thu</th></tr></thead><tbody>
        <?php foreach ($chartLabels as $index => $label): ?><tr><td><?= e($label) ?></td><td class="text-end"><?= e(formatMoney($chartValues[$index])) ?></td></tr><?php endforeach; ?>
        <?php if (!$chartLabels): ?><tr><td colspan="2" class="text-center text-secondary">Không có kỳ báo cáo.</td></tr><?php endif; ?>
    </tbody></table></div></div></div>
    <div class="col-xl-5"><div class="panel-card h-100"><h2 class="panel-title">10 dịch vụ được dùng nhiều</h2><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Dịch vụ</th><th class="text-end">Lượt</th><th class="text-end">Khối lượng</th></tr></thead><tbody>
        <?php if (!$report['top_services']): ?><tr><td colspan="3" class="text-center text-secondary">Chưa có dịch vụ trong kỳ.</td></tr><?php endif; ?>
        <?php foreach ($report['top_services'] as $service): ?><tr><td><?= e($service['ten_dv']) ?></td><td class="text-end"><?= e($service['so_lan_dung']) ?></td><td class="text-end"><?= e(number_format((float)$service['tong_khoi_luong'], 2, ',', '.')) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div>
</div>
<script>
document.getElementById('ky')?.addEventListener('change', (event) => {
    const field = document.getElementById('gia_tri');
    const label = document.getElementById('reportValueLabel');
    const type = event.target.value;
    field.type = type === 'ngay' ? 'date' : (type === 'thang' ? 'month' : 'number');
    field.min = type === 'nam' ? '2000' : '';
    field.max = type === 'nam' ? '2100' : '';
    field.step = type === 'nam' ? '1' : '';
    field.value = type === 'ngay' ? '<?= e(date('Y-m-d')) ?>' : (type === 'thang' ? '<?= e(date('Y-m')) ?>' : '<?= e(date('Y')) ?>');
    label.textContent = type === 'ngay' ? 'Ngày' : (type === 'thang' ? 'Tháng' : 'Năm');
});
</script>
<script src="<?= e(BASE_URL) ?>/assets/js/charts.js"></script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
