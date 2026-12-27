<?php
/** Tạo tài khoản mới và gắn với hồ sơ theo vai trò được chọn. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getPDO();
$errors = [];
$username = trim((string)($_POST['ten_dang_nhap'] ?? ''));
$role = (string)($_POST['vai_tro'] ?? 'khachhang');
$customerId = (int)($_POST['ma_kh'] ?? 0);
$employeeId = (int)($_POST['ma_nv'] ?? 0);
$roleNames = ['admin' => 'Quản trị viên', 'nhanvien' => 'Nhân viên', 'khachhang' => 'Khách hàng'];

$customers = $pdo->prepare('SELECT kh.ma_kh, kh.ho_ten FROM KHACH_HANG kh WHERE NOT EXISTS (SELECT 1 FROM TAI_KHOAN tk WHERE tk.ma_kh = kh.ma_kh) ORDER BY kh.ho_ten');
$customers->execute();
$customers = $customers->fetchAll();
$employees = $pdo->prepare('SELECT nv.ma_nv, nv.ho_ten FROM NHAN_VIEN nv WHERE NOT EXISTS (SELECT 1 FROM TAI_KHOAN tk WHERE tk.ma_nv = nv.ma_nv) ORDER BY nv.ho_ten');
$employees->execute();
$employees = $employees->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string)($_POST['mat_khau'] ?? '');
    if (!verifyCsrfToken()) $errors[] = 'Phiên làm việc hết hạn. Hãy tải lại trang.';
    if (!preg_match('/^[a-zA-Z0-9_.-]{4,30}$/', $username)) $errors[] = 'Tên đăng nhập cần 4–30 ký tự hợp lệ.';
    if (!isset($roleNames[$role])) $errors[] = 'Vai trò không hợp lệ.';
    if (strlen($password) < 8) $errors[] = 'Mật khẩu cần ít nhất 8 ký tự.';
    $bindCustomer = null;
    $bindEmployee = null;
    if ($role === 'khachhang') {
        $bindCustomer = $customerId;
        if (!$bindCustomer) $errors[] = 'Hãy chọn hồ sơ khách hàng chưa có tài khoản.';
    } elseif ($role === 'nhanvien') {
        $bindEmployee = $employeeId;
        if (!$bindEmployee) $errors[] = 'Hãy chọn hồ sơ nhân viên chưa có tài khoản.';
    }
    if (!$errors) {
        try {
            $stmt = $pdo->prepare('INSERT INTO TAI_KHOAN (ten_dang_nhap, mat_khau, vai_tro, ma_kh, ma_nv, trang_thai) VALUES (:username, :password, :role, :customer, :employee, 1)');
            $stmt->execute(['username' => $username, 'password' => password_hash($password, PASSWORD_DEFAULT), 'role' => $role, 'customer' => $bindCustomer, 'employee' => $bindEmployee]);
            setFlash('success', 'Đã tạo tài khoản mới.');
            redirect('admin/accounts/index.php');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $errors[] = (string)$exception->getCode() === '23000' ? 'Tên đăng nhập hoặc hồ sơ đã được gắn với tài khoản khác.' : 'Không thể tạo tài khoản. Hãy kiểm tra dữ liệu và kết nối.';
        }
    }
}
$pageTitle = 'Thêm tài khoản';
require __DIR__ . '/../../includes/header.php';
?>
<div class="panel-card"><h1 class="panel-title">Thêm tài khoản</h1>
    <?php foreach ($errors as $message): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endforeach; ?>
    <form method="post" class="needs-validation" novalidate><?= csrfField() ?>
        <div class="mb-3"><label class="form-label" for="ten_dang_nhap">Tên đăng nhập</label><input class="form-control" id="ten_dang_nhap" name="ten_dang_nhap" value="<?= e($username) ?>" minlength="4" maxlength="30" required></div>
        <div class="mb-3"><label class="form-label" for="mat_khau">Mật khẩu (ít nhất 8 ký tự)</label><input class="form-control" type="password" id="mat_khau" name="mat_khau" minlength="8" required></div>
        <div class="mb-3"><label class="form-label" for="vai_tro">Vai trò</label><select class="form-select" id="vai_tro" name="vai_tro" required><?php foreach ($roleNames as $key => $label): ?><option value="<?= e($key) ?>" <?= $role === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><div class="form-text">Tài khoản khách hàng/nhân viên cần gắn với hồ sơ tương ứng.</div></div>
        <div class="mb-3"><label class="form-label" for="ma_kh">Hồ sơ khách hàng (dùng cho vai trò khách hàng)</label><select class="form-select" id="ma_kh" name="ma_kh"><option value="0">-- Chọn khách hàng --</option><?php foreach ($customers as $customer): ?><option value="<?= e($customer['ma_kh']) ?>" <?= $customerId === (int)$customer['ma_kh'] ? 'selected' : '' ?>>KH<?= e(str_pad((string)$customer['ma_kh'], 4, '0', STR_PAD_LEFT)) ?> — <?= e($customer['ho_ten']) ?></option><?php endforeach; ?></select></div>
        <div class="mb-3"><label class="form-label" for="ma_nv">Hồ sơ nhân viên (dùng cho vai trò nhân viên)</label><select class="form-select" id="ma_nv" name="ma_nv"><option value="0">-- Chọn nhân viên --</option><?php foreach ($employees as $employee): ?><option value="<?= e($employee['ma_nv']) ?>" <?= $employeeId === (int)$employee['ma_nv'] ? 'selected' : '' ?>>NV<?= e(str_pad((string)$employee['ma_nv'], 4, '0', STR_PAD_LEFT)) ?> — <?= e($employee['ho_ten']) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-primary" type="submit">Tạo tài khoản</button><a class="btn btn-light" href="<?= e(BASE_URL) ?>/admin/accounts/index.php">Hủy</a>
    </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
