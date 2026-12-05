<?php
/** TODO: Nối dịch vụ gửi email để hoàn thiện quy trình đặt lại mật khẩu an toàn. */
require_once __DIR__ . '/../includes/functions.php';
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notice = verifyCsrfToken()
        ? 'Đã nhận yêu cầu. Chức năng gửi email khôi phục sẽ được bổ sung ở giai đoạn sau.'
        : 'Phiên làm việc hết hạn. Vui lòng tải lại trang.';
}
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Quên mật khẩu</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="<?= e(BASE_URL) ?>/assets/css/style.css" rel="stylesheet"></head>
<body class="auth-page"><main class="auth-card"><h1>Quên mật khẩu</h1><p class="text-secondary">Nhập email đã đăng ký để nhận hướng dẫn khôi phục.</p>
<?php if ($notice): ?><div class="alert alert-info"><?= e($notice) ?></div><?php endif; ?>
<form method="post"><?= csrfField() ?><label class="form-label" for="email">Email</label><input class="form-control mb-3" type="email" id="email" name="email" required><button class="btn btn-primary w-100">Gửi yêu cầu</button></form>
<a class="d-block mt-3 text-center" href="<?= e(BASE_URL) ?>/auth/login.php">Quay lại đăng nhập</a></main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
