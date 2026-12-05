<?php
/** TODO: xem danh sách đơn hàng cá nhân. Màn hình nghiệp vụ sẽ được hoàn thiện ở giai đoạn tiếp theo. */
require_once dirname(__DIR__, 1) . '/includes/auth.php';
requireRole('khachhang');
$pageTitle = 'Đơn hàng của tôi';
require dirname(__DIR__, 1) . '/includes/header.php';
?>
<div class="panel-card">
    <h1 class="panel-title">Đơn hàng của tôi</h1>
    <div class="alert alert-info mb-0" role="status">
        Giao diện nền đã sẵn sàng. TODO: bổ sung xử lý xem danh sách đơn hàng cá nhân. Các thao tác ghi dữ liệu phải dùng PDO prepared statements và xác thực CSRF.
    </div>
</div>
<?php require dirname(__DIR__, 1) . '/includes/footer.php'; ?>