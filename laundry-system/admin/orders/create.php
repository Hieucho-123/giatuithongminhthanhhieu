<?php
/** TODO: tạo đơn, chọn dịch vụ và tính thành tiền. Màn hình nghiệp vụ sẽ được hoàn thiện ở giai đoạn tiếp theo. */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole('admin', 'nhanvien');
$pageTitle = 'Tạo đơn hàng';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="panel-card">
    <h1 class="panel-title">Tạo đơn hàng</h1>
    <div class="alert alert-info mb-0" role="status">
        Giao diện nền đã sẵn sàng. TODO: bổ sung xử lý tạo đơn, chọn dịch vụ và tính thành tiền. Các thao tác ghi dữ liệu phải dùng PDO prepared statements và xác thực CSRF.
    </div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>