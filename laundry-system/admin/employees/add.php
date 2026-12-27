<?php
/** Tạo hồ sơ nhân viên, trạng thái ban đầu là đang làm. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$errors = [];
$values = ['ho_ten' => '', 'so_dien_thoai' => '', 'chuc_vu' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $_) $values[$key] = trim((string)($_POST[$key] ?? ''));
    $nameLength = function_exists('mb_strlen') ? mb_strlen($values['ho_ten']) : strlen($values['ho_ten']);
    if (!verifyCsrfToken()) $errors[] = 'Phiên làm việc hết hạn. Hãy tải lại trang.';
    if ($nameLength < 2 || $nameLength > 120) $errors[] = 'Họ tên cần từ 2 đến 120 ký tự.';
    if (!preg_match('/^[0-9+() .-]{9,20}$/', $values['so_dien_thoai'])) $errors[] = 'Số điện thoại chưa hợp lệ.';
    if ($values['chuc_vu'] === '' || strlen($values['chuc_vu']) > 80) $errors[] = 'Vui lòng nhập chức vụ không quá 80 ký tự.';
    if (!$errors) {
        try {
            $stmt = getPDO()->prepare('INSERT INTO NHAN_VIEN (ho_ten, so_dien_thoai, chuc_vu, trang_thai) VALUES (:name, :phone, :position, 1)');
            $stmt->execute(['name' => $values['ho_ten'], 'phone' => $values['so_dien_thoai'], 'position' => $values['chuc_vu']]);
            $code = 'NV' . str_pad((string)getPDO()->lastInsertId(), 4, '0', STR_PAD_LEFT);
            setFlash('success', 'Đã thêm nhân viên ' . $code . '.');
            redirect('admin/employees/index.php');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $errors[] = 'Không thể thêm nhân viên lúc này.';
        }
    }
}
$pageTitle = 'Thêm nhân viên';
require __DIR__ . '/../../includes/header.php';
?>
<div class="panel-card"><h1 class="panel-title">Thêm nhân viên</h1><?php foreach ($errors as $message): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endforeach; ?>
<form method="post" class="needs-validation" novalidate><?= csrfField() ?>
    <div class="mb-3"><label class="form-label" for="ho_ten">Họ và tên</label><input class="form-control" id="ho_ten" name="ho_ten" maxlength="120" value="<?= e($values['ho_ten']) ?>" required></div>
    <div class="mb-3"><label class="form-label" for="so_dien_thoai">Số điện thoại</label><input class="form-control" id="so_dien_thoai" name="so_dien_thoai" inputmode="tel" pattern="[0-9+() .-]{9,20}" value="<?= e($values['so_dien_thoai']) ?>" required></div>
    <div class="mb-3"><label class="form-label" for="chuc_vu">Chức vụ</label><input class="form-control" id="chuc_vu" name="chuc_vu" maxlength="80" value="<?= e($values['chuc_vu']) ?>" required></div>
    <button class="btn btn-primary" type="submit">Lưu nhân viên</button> <a class="btn btn-light" href="<?= e(BASE_URL) ?>/admin/employees/index.php">Hủy</a>
</form></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
