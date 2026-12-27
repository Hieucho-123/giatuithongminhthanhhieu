<?php
/** Thêm hồ sơ khách hàng từ biểu mẫu có CSRF và kiểm tra dữ liệu. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin', 'nhanvien');
$errors = [];
$values = ['ho_ten' => '', 'so_dien_thoai' => '', 'dia_chi' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $_) $values[$key] = trim((string)($_POST[$key] ?? ''));
    $nameLength = function_exists('mb_strlen') ? mb_strlen($values['ho_ten']) : strlen($values['ho_ten']);
    if (!verifyCsrfToken()) $errors[] = 'Phiên làm việc hết hạn. Hãy tải lại trang.';
    if ($nameLength < 2 || $nameLength > 120) $errors[] = 'Họ tên cần từ 2 đến 120 ký tự.';
    if (!preg_match('/^[0-9+() .-]{9,20}$/', $values['so_dien_thoai'])) $errors[] = 'Số điện thoại chưa hợp lệ.';
    if (strlen($values['dia_chi']) > 255) $errors[] = 'Địa chỉ không được quá 255 ký tự.';
    if ($values['email'] !== '' && (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 150)) $errors[] = 'Email chưa đúng định dạng hoặc vượt quá 150 ký tự.';
    if (!$errors) {
        try {
            $stmt = getPDO()->prepare('INSERT INTO KHACH_HANG (ho_ten, so_dien_thoai, dia_chi, email) VALUES (:name, :phone, :address, :email)');
            $stmt->execute(['name' => $values['ho_ten'], 'phone' => $values['so_dien_thoai'], 'address' => $values['dia_chi'], 'email' => $values['email'] ?: null]);
            $code = 'KH' . str_pad((string)getPDO()->lastInsertId(), 4, '0', STR_PAD_LEFT);
            setFlash('success', 'Đã thêm khách hàng ' . $code . '.');
            redirect('admin/customers/index.php');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $errors[] = 'Không thể thêm khách hàng. Hãy kiểm tra kết nối cơ sở dữ liệu.';
        }
    }
}
$pageTitle = 'Thêm khách hàng';
require __DIR__ . '/../../includes/header.php';
?>
<div class="panel-card"><h1 class="panel-title">Thêm khách hàng</h1>
    <?php foreach ($errors as $message): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endforeach; ?>
    <form method="post" class="needs-validation" novalidate><?= csrfField() ?>
        <div class="mb-3"><label class="form-label" for="ho_ten">Họ và tên</label><input class="form-control" id="ho_ten" name="ho_ten" maxlength="120" value="<?= e($values['ho_ten']) ?>" required></div>
        <div class="mb-3"><label class="form-label" for="so_dien_thoai">Số điện thoại</label><input class="form-control" id="so_dien_thoai" name="so_dien_thoai" inputmode="tel" pattern="[0-9+() .-]{9,20}" value="<?= e($values['so_dien_thoai']) ?>" required></div>
        <div class="mb-3"><label class="form-label" for="dia_chi">Địa chỉ</label><input class="form-control" id="dia_chi" name="dia_chi" maxlength="255" value="<?= e($values['dia_chi']) ?>"></div>
        <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" maxlength="150" value="<?= e($values['email']) ?>"></div>
        <button class="btn btn-primary" type="submit">Lưu khách hàng</button><a class="btn btn-light" href="<?= e(BASE_URL) ?>/admin/customers/index.php">Hủy</a>
    </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
