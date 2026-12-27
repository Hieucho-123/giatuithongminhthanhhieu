<?php
/** Chỉ tạo tài khoản khách hàng, kèm hồ sơ khách trong cùng giao dịch. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) redirect(roleHome((string)currentUser()['role']));
$errors = [];
$values = ['ho_ten' => '', 'so_dien_thoai' => '', 'dia_chi' => '', 'email' => '', 'ten_dang_nhap' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $_) $values[$key] = trim((string)($_POST[$key] ?? ''));
    $password = (string)($_POST['mat_khau'] ?? '');
    if (!verifyCsrfToken()) $errors[] = 'Phiên làm việc hết hạn. Hãy tải lại trang.';
    $nameLength = function_exists('mb_strlen') ? mb_strlen($values['ho_ten']) : strlen($values['ho_ten']);
    if ($nameLength < 2 || $nameLength > 120) $errors[] = 'Họ tên cần từ 2 đến 120 ký tự.';
    if (!preg_match('/^[0-9+() .-]{9,20}$/', $values['so_dien_thoai'])) $errors[] = 'Số điện thoại cần từ 9 đến 20 ký tự hợp lệ.';
    if (strlen($values['dia_chi']) > 255) $errors[] = 'Địa chỉ không được quá 255 ký tự.';
    if ($values['email'] !== '' && (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 150)) $errors[] = 'Email chưa đúng định dạng hoặc vượt quá 150 ký tự.';
    if (!preg_match('/^[a-zA-Z0-9_.-]{4,30}$/', $values['ten_dang_nhap'])) $errors[] = 'Tên đăng nhập cần 4–30 ký tự chữ, số, dấu chấm, gạch dưới hoặc gạch ngang.';
    if (strlen($password) < 8) $errors[] = 'Mật khẩu cần ít nhất 8 ký tự.';
    if ($password !== (string)($_POST['xac_nhan_mat_khau'] ?? '')) $errors[] = 'Mật khẩu xác nhận chưa khớp.';

    if (!$errors) {
        $pdo = null;
        try {
            $pdo = getPDO();
            $pdo->beginTransaction();
            $customer = $pdo->prepare('INSERT INTO KHACH_HANG (ho_ten, so_dien_thoai, dia_chi, email) VALUES (:name, :phone, :address, :email)');
            $customer->execute(['name' => $values['ho_ten'], 'phone' => $values['so_dien_thoai'], 'address' => $values['dia_chi'], 'email' => $values['email'] ?: null]);
            $customerId = (int)$pdo->lastInsertId();
            $account = $pdo->prepare('INSERT INTO TAI_KHOAN (ten_dang_nhap, mat_khau, vai_tro, ma_kh, trang_thai) VALUES (:username, :password, \'khachhang\', :customer_id, 1)');
            $account->execute(['username' => $values['ten_dang_nhap'], 'password' => password_hash($password, PASSWORD_DEFAULT), 'customer_id' => $customerId]);
            $pdo->commit();
            setFlash('success', 'Đăng ký thành công. Vui lòng đăng nhập.');
            redirect('auth/login.php');
        } catch (PDOException $exception) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
            error_log($exception->getMessage());
            $errors[] = (string)$exception->getCode() === '23000' ? 'Tên đăng nhập đã được sử dụng.' : 'Không thể tạo tài khoản. Hãy kiểm tra kết nối cơ sở dữ liệu.';
        }
    }
}
$shop = getShopSettings();
?>
<!doctype html><html lang="vi"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng ký | <?= e($shop['ten_tiem'] ?? APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css?v=<?= (int)filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
</head><body class="auth-page"><main class="auth-card auth-card-wide">
    <div class="auth-logo"><i class="bi bi-droplet-half"></i></div><h1>Tạo tài khoản khách hàng</h1>
    <?php foreach ($errors as $message): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endforeach; ?>
    <form method="post" class="needs-validation" novalidate><?= csrfField() ?>
        <label class="form-label" for="ho_ten">Họ và tên</label><input class="form-control mb-3" id="ho_ten" name="ho_ten" maxlength="120" value="<?= e($values['ho_ten']) ?>" required>
        <label class="form-label" for="so_dien_thoai">Số điện thoại</label><input class="form-control mb-3" id="so_dien_thoai" name="so_dien_thoai" value="<?= e($values['so_dien_thoai']) ?>" inputmode="tel" pattern="[0-9+() .-]{9,20}" required>
        <label class="form-label" for="dia_chi">Địa chỉ</label><input class="form-control mb-3" id="dia_chi" name="dia_chi" maxlength="255" value="<?= e($values['dia_chi']) ?>">
        <label class="form-label" for="email">Email (không bắt buộc)</label><input class="form-control mb-3" type="email" id="email" name="email" maxlength="150" value="<?= e($values['email']) ?>">
        <label class="form-label" for="ten_dang_nhap">Tên đăng nhập</label><input class="form-control mb-3" id="ten_dang_nhap" name="ten_dang_nhap" value="<?= e($values['ten_dang_nhap']) ?>" minlength="4" maxlength="30" required>
        <label class="form-label" for="mat_khau">Mật khẩu (ít nhất 8 ký tự)</label><input class="form-control mb-3" type="password" id="mat_khau" name="mat_khau" minlength="8" required>
        <label class="form-label" for="xac_nhan_mat_khau">Nhập lại mật khẩu</label><input class="form-control mb-3" type="password" id="xac_nhan_mat_khau" name="xac_nhan_mat_khau" minlength="8" required>
        <button class="btn btn-primary w-100" type="submit">Đăng ký</button>
    </form><p class="mt-3 mb-0 text-center"><a href="<?= e(BASE_URL) ?>/auth/login.php">Quay lại đăng nhập</a></p>
</main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= e(BASE_URL) ?>/assets/js/main.js"></script></body></html>
