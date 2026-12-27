<?php
/** Đặt lại mật khẩu khách hàng khi tên đăng nhập và email khớp hồ sơ. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$error = '';
$username = trim((string)($_POST['ten_dang_nhap'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string)($_POST['mat_khau_moi'] ?? '');
    if (!verifyCsrfToken()) $error = 'Phiên làm việc hết hạn. Hãy tải lại trang.';
    elseif ($username === '' || strlen($username) > 50 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $error = 'Vui lòng nhập tên đăng nhập và email hợp lệ.';
    elseif (strlen($password) < 8) $error = 'Mật khẩu mới cần ít nhất 8 ký tự.';
    elseif ($password !== (string)($_POST['xac_nhan_mat_khau'] ?? '')) $error = 'Mật khẩu xác nhận chưa khớp.';
    else {
        try {
            $stmt = getPDO()->prepare(
                'SELECT tk.ma_tk, kh.email FROM TAI_KHOAN tk
                 INNER JOIN KHACH_HANG kh ON kh.ma_kh = tk.ma_kh
                 WHERE tk.ten_dang_nhap = :username AND tk.vai_tro = \'khachhang\' AND tk.trang_thai = 1 LIMIT 1'
            );
            $stmt->execute(['username' => $username]);
            $account = $stmt->fetch();
            $emailMatches = $account && $account['email'] !== null
                && hash_equals(strtolower(trim((string)$account['email'])), strtolower($email));
            if (!$emailMatches) {
                $error = 'Tên đăng nhập và email chưa khớp với hồ sơ khách hàng.';
            } else {
                $update = getPDO()->prepare('UPDATE TAI_KHOAN SET mat_khau = :password WHERE ma_tk = :id');
                $update->execute(['password' => password_hash($password, PASSWORD_DEFAULT), 'id' => $account['ma_tk']]);
                setFlash('success', 'Đặt lại mật khẩu thành công. Hãy đăng nhập bằng mật khẩu mới.');
                redirect('auth/login.php');
            }
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Không thể đặt lại mật khẩu lúc này. Hãy kiểm tra kết nối cơ sở dữ liệu.';
        }
    }
}
?>
<!doctype html><html lang="vi"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Quên mật khẩu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css?v=<?= (int)filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
</head><body class="auth-page"><main class="auth-card">
    <div class="auth-logo"><i class="bi bi-key"></i></div><h1>Đặt lại mật khẩu</h1>
    <p class="text-secondary">Nhập tên đăng nhập, email và mật khẩu mới. Email cần khớp với hồ sơ khách hàng đã đăng ký; quản trị viên có thể đặt lại tài khoản nhân viên trong phần Quản lý tài khoản.</p>
    <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="needs-validation" novalidate><?= csrfField() ?>
        <label class="form-label" for="ten_dang_nhap">Tên đăng nhập</label><input class="form-control mb-3" id="ten_dang_nhap" name="ten_dang_nhap" value="<?= e($username) ?>" required>
        <label class="form-label" for="email">Email đã đăng ký</label><input class="form-control mb-3" type="email" id="email" name="email" maxlength="150" value="<?= e($email) ?>" required>
        <label class="form-label" for="mat_khau_moi">Mật khẩu mới</label><input class="form-control mb-3" type="password" id="mat_khau_moi" name="mat_khau_moi" minlength="8" required>
        <label class="form-label" for="xac_nhan_mat_khau">Nhập lại mật khẩu</label><input class="form-control mb-3" type="password" id="xac_nhan_mat_khau" name="xac_nhan_mat_khau" minlength="8" required>
        <button class="btn btn-primary w-100" type="submit">Đặt lại mật khẩu</button>
    </form><a class="d-block mt-3 text-center" href="<?= e(BASE_URL) ?>/auth/login.php">Quay lại đăng nhập</a>
</main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= e(BASE_URL) ?>/assets/js/main.js"></script></body></html>
