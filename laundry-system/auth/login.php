<?php
/** Đăng nhập bằng password_verify() cho mọi tài khoản. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) redirect(roleHome((string)currentUser()['role']));
$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['ten_dang_nhap'] ?? ''));
    $password = (string)($_POST['mat_khau'] ?? '');
    if (!verifyCsrfToken()) {
        $error = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
    } elseif ($username === '' || $password === '') {
        $error = 'Vui lòng nhập tên đăng nhập và mật khẩu.';
    } else {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare(
                'SELECT tk.ma_tk, tk.ten_dang_nhap, tk.mat_khau, tk.vai_tro, tk.trang_thai,
                        tk.ma_kh, tk.ma_nv, COALESCE(kh.ho_ten, nv.ho_ten, tk.ten_dang_nhap) AS ho_ten
                 FROM TAI_KHOAN tk
                 LEFT JOIN KHACH_HANG kh ON kh.ma_kh = tk.ma_kh
                 LEFT JOIN NHAN_VIEN nv ON nv.ma_nv = tk.ma_nv
                 WHERE tk.ten_dang_nhap = :username LIMIT 1'
            );
            $stmt->execute(['username' => $username]);
            $account = $stmt->fetch();
            if ($account && (int)$account['trang_thai'] === 1 && password_verify($password, $account['mat_khau'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int)$account['ma_tk'], 'username' => $account['ten_dang_nhap'],
                    'name' => $account['ho_ten'], 'role' => $account['vai_tro'],
                    'customer_id' => $account['ma_kh'] ? (int)$account['ma_kh'] : null,
                    'employee_id' => $account['ma_nv'] ? (int)$account['ma_nv'] : null,
                ];
                redirect(roleHome($account['vai_tro']));
            }
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng, hoặc tài khoản đã bị khóa.';
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Chưa kết nối được cơ sở dữ liệu. Hãy kiểm tra config/database.php và MySQL.';
        }
    }
}
$shop = getShopSettings();
?>
<!doctype html>
<html lang="vi"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập | <?= e($shop['ten_tiem'] ?? APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css" rel="stylesheet">
</head><body class="auth-page">
<main class="auth-card">
    <div class="auth-logo"><i class="bi bi-droplet-half"></i></div>
    <h1>Đăng nhập</h1><p class="text-secondary">Quản lý tiệm giặt ủi dễ dàng hơn</p>
    <?php foreach (getFlashMessages() as $flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endforeach; ?>
    <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="needs-validation" novalidate>
        <?= csrfField() ?>
        <label class="form-label" for="ten_dang_nhap">Tên đăng nhập</label>
        <input class="form-control mb-3" id="ten_dang_nhap" name="ten_dang_nhap" value="<?= e($username) ?>" autocomplete="username" required>
        <label class="form-label" for="mat_khau">Mật khẩu</label>
        <input class="form-control mb-3" type="password" id="mat_khau" name="mat_khau" autocomplete="current-password" required>
        <button class="btn btn-primary w-100" type="submit">Đăng nhập</button>
    </form>
    <div class="auth-links"><a href="<?= e(BASE_URL) ?>/auth/register.php">Đăng ký tài khoản khách hàng</a><a href="<?= e(BASE_URL) ?>/auth/forgot-password.php">Quên mật khẩu?</a></div>
</main>
<script src="<?= e(BASE_URL) ?>/assets/js/main.js"></script>
</body></html>
