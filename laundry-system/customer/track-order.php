<?php
/** TODO: theo dõi tiến trình đơn hàng. Màn hình nghiệp vụ sẽ được hoàn thiện ở giai đoạn tiếp theo. */
require_once dirname(__DIR__, 1) . '/includes/auth.php';
requireRole('khachhang');
$pageTitle = 'Theo dõi đơn hàng';
require dirname(__DIR__, 1) . '/includes/header.php';
?>
<div class="panel-card">
    <h1 class="panel-title">Theo dõi đơn hàng</h1>
    <div class="alert alert-info mb-0" role="status">
        Giao diện nền đã sẵn sàng. TODO: bổ sung xử lý theo dõi tiến trình đơn hàng. Các thao tác ghi dữ liệu phải dùng PDO prepared statements và xác thực CSRF.
    </div>
</div>
<?php require dirname(__DIR__, 1) . '/includes/footer.php'; ?>