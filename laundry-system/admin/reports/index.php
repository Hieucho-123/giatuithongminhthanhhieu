<?php
/** TODO: thống kê doanh thu và hoạt động. Màn hình nghiệp vụ sẽ được hoàn thiện ở giai đoạn tiếp theo. */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole('admin');
$pageTitle = 'Báo cáo';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="panel-card">
    <h1 class="panel-title">Báo cáo</h1>
    <div class="alert alert-info mb-0" role="status">
        Giao diện nền đã sẵn sàng. TODO: bổ sung xử lý thống kê doanh thu và hoạt động. Các thao tác ghi dữ liệu phải dùng PDO prepared statements và xác thực CSRF.
    </div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>