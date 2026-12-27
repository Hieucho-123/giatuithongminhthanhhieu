<?php
/** Sửa tên/vai trò/liên kết hồ sơ hoặc đặt lại mật khẩu tài khoản. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getPDO();
$id = filter_var($_GET['id'] ?? $_POST['ma_tk'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { setFlash('danger', 'Mã tài khoản không hợp lệ.'); redirect('admin/accounts/index.php'); }
$accountQuery = $pdo->prepare(
    'SELECT tk.ma_tk, tk.ten_dang_nhap, tk.vai_tro, tk.ma_kh, tk.ma_nv,
            COALESCE(kh.ho_ten, nv.ho_ten, \'\') AS ho_ten
     FROM TAI_KHOAN tk LEFT JOIN KHACH_HANG kh ON kh.ma_kh = tk.ma_kh
     LEFT JOIN NHAN_VIEN nv ON nv.ma_nv = tk.ma_nv WHERE tk.ma_tk = :id LIMIT 1'
);
$accountQuery->execute(['id' => $id]);
$account = $accountQuery->fetch();
if (!$account) { setFlash('danger', 'Không tìm thấy tài khoản.'); redirect('admin/accounts/index.php'); }
$errors = [];
$roleNames = ['admin' => 'Quản trị viên', 'nhanvien' => 'Nhân viên', 'khachhang' => 'Khách hàng'];
$username = trim((string)($_POST['ten_dang_nhap'] ?? $account['ten_dang_nhap']));
$role = (string)($_POST['vai_tro'] ?? $account['vai_tro']);
$customerId = (int)($_POST['ma_kh'] ?? $account['ma_kh'] ?? 0);
$employeeId = (int)($_POST['ma_nv'] ?? $account['ma_nv'] ?? 0);

$customerQuery = $pdo->prepare('SELECT kh.ma_kh, kh.ho_ten FROM KHACH_HANG kh WHERE NOT EXISTS (SELECT 1 FROM TAI_KHOAN tk WHERE tk.ma_kh = kh.ma_kh AND tk.ma_tk <> :account_id) ORDER BY kh.ho_ten');
$customerQuery->execute(['account_id' => $id]);
$customers = $customerQuery->fetchAll();
$employeeQuery = $pdo->prepare('SELECT nv.ma_nv, nv.ho_ten FROM NHAN_VIEN nv WHERE NOT EXISTS (SELECT 1 FROM TAI_KHOAN tk WHERE tk.ma_nv = nv.ma_nv AND tk.ma_tk <> :account_id) ORDER BY nv.ho_ten');
$employeeQuery->execute(['account_id' => $id]);
$employees = $employeeQuery->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'update');
    if (!verifyCsrfToken()) $errors[] = 'Phiên làm việc hết hạn. Hãy tải lại trang.';
    elseif ($action === 'reset_password') {
        $newPassword = (string)($_POST['mat_khau_moi'] ?? '');
        if (strlen($newPassword) < 8) $errors[] = 'Mật khẩu mới cần ít nhất 8 ký tự.';
        if ($newPassword !== (string)($_POST['xac_nhan_mat_khau'] ?? '')) $errors[] = 'Mật khẩu xác nhận chưa khớp.';
        if (!$errors) {
            $stmt = $pdo->prepare('UPDATE TAI_KHOAN SET mat_khau = :password WHERE ma_tk = :id');
            $stmt->execute(['password' => password_hash($newPassword, PASSWORD_DEFAULT), 'id' => $id]);
            setFlash('success', 'Đã đặt lại mật khẩu tài khoản.');
            redirect('admin/accounts/edit.php?id=' . $id);
        }
    } else {
        if (!preg_match('/^[a-zA-Z0-9_.-]{4,30}$/', $username)) $errors[] = 'Tên đăng nhập cần 4–30 ký tự hợp lệ.';
        if (!isset($roleNames[$role])) $errors[] = 'Vai trò không hợp lệ.';
        if ((int)$id === (int)currentUser()['id'] && $role !== 'admin') $errors[] = 'Bạn không thể đổi vai trò của tài khoản quản trị đang sử dụng.';
        $bindCustomer = $role === 'khachhang' ? $customerId : null;
        $bindEmployee = $role === 'nhanvien' ? $employeeId : null;
        if ($role === 'khachhang' && !$bindCustomer) $errors[] = 'Hãy chọn hồ sơ khách hàng.';
        if ($role === 'nhanvien' && !$bindEmployee) $errors[] = 'Hãy chọn hồ sơ nhân viên.';
        if (!$errors) {
            try {
                $stmt = $pdo->prepare('UPDATE TAI_KHOAN SET ten_dang_nhap = :username, vai_tro = :role, ma_kh = :customer, ma_nv = :employee WHERE ma_tk = :id');
                $stmt->execute(['username' => $username, 'role' => $role, 'customer' => $bindCustomer, 'employee' => $bindEmployee, 'id' => $id]);
                setFlash('success', 'Đã cập nhật tài khoản.');
                redirect('admin/accounts/edit.php?id=' . $id);
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $errors[] = (string)$exception->getCode() === '23000' ? 'Tên đăng nhập hoặc hồ sơ đã gắn với tài khoản khác.' : 'Không thể cập nhật tài khoản.';
            }
        }
    }
}
$pageTitle = 'Sửa tài khoản';
require __DIR__ . '/../../includes/header.php';
?>
<div class="panel-card mb-3"><h1 class="panel-title">Sửa tài khoản TK<?= e(str_pad((string)$id, 4, '0', STR_PAD_LEFT)) ?></h1>
    <?php foreach ($errors as $message): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endforeach; ?>
    <form method="post" class="needs-validation" novalidate><?= csrfField() ?><input type="hidden" name="ma_tk" value="<?= e($id) ?>"><input type="hidden" name="action" value="update">
        <div class="mb-3"><label class="form-label" for="ten_dang_nhap">Tên đăng nhập</label><input class="form-control" id="ten_dang_nhap" name="ten_dang_nhap" value="<?= e($username) ?>" minlength="4" maxlength="30" required></div>
        <div class="mb-3"><label class="form-label" for="vai_tro">Vai trò</label><select class="form-select" id="vai_tro" name="vai_tro" required><?php foreach ($roleNames as $key => $label): ?><option value="<?= e($key) ?>" <?= $role === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div class="mb-3"><label class="form-label" for="ma_kh">Hồ sơ khách hàng</label><select class="form-select" id="ma_kh" name="ma_kh"><option value="0">-- Không gắn hồ sơ khách --</option><?php foreach ($customers as $customer): ?><option value="<?= e($customer['ma_kh']) ?>" <?= $customerId === (int)$customer['ma_kh'] ? 'selected' : '' ?>>KH<?= e(str_pad((string)$customer['ma_kh'], 4, '0', STR_PAD_LEFT)) ?> — <?= e($customer['ho_ten']) ?></option><?php endforeach; ?></select></div>
        <div class="mb-3"><label class="form-label" for="ma_nv">Hồ sơ nhân viên</label><select class="form-select" id="ma_nv" name="ma_nv"><option value="0">-- Không gắn hồ sơ nhân viên --</option><?php foreach ($employees as $employee): ?><option value="<?= e($employee['ma_nv']) ?>" <?= $employeeId === (int)$employee['ma_nv'] ? 'selected' : '' ?>>NV<?= e(str_pad((string)$employee['ma_nv'], 4, '0', STR_PAD_LEFT)) ?> — <?= e($employee['ho_ten']) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-primary" type="submit">Lưu thay đổi</button><a class="btn btn-light" href="<?= e(BASE_URL) ?>/admin/accounts/index.php">Quay lại</a>
    </form>
</div>
<div class="panel-card"><h2 class="panel-title">Đặt lại mật khẩu</h2><p class="text-secondary">Mật khẩu mới sẽ được băm trước khi lưu.</p>
    <form method="post" class="needs-validation" novalidate onsubmit="return confirm('Đặt lại mật khẩu cho tài khoản này?')"><?= csrfField() ?><input type="hidden" name="ma_tk" value="<?= e($id) ?>"><input type="hidden" name="action" value="reset_password">
        <div class="row g-3"><div class="col-md-6"><label class="form-label" for="mat_khau_moi">Mật khẩu mới</label><input class="form-control" type="password" id="mat_khau_moi" name="mat_khau_moi" minlength="8" required></div><div class="col-md-6"><label class="form-label" for="xac_nhan_mat_khau">Nhập lại mật khẩu</label><input class="form-control" type="password" id="xac_nhan_mat_khau" name="xac_nhan_mat_khau" minlength="8" required></div></div>
        <button class="btn btn-outline-danger mt-3" type="submit">Đặt lại mật khẩu</button>
    </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
