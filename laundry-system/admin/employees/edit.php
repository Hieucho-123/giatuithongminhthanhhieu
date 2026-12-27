<?php
/** Cập nhật thông tin và trạng thái làm việc của nhân viên. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$id = filter_var($_GET['id'] ?? $_POST['ma_nv'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { setFlash('danger', 'Mã nhân viên không hợp lệ.'); redirect('admin/employees/index.php'); }
$pdo = getPDO();
$stmt = $pdo->prepare('SELECT ma_nv, ho_ten, so_dien_thoai, chuc_vu, trang_thai FROM NHAN_VIEN WHERE ma_nv = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$employee = $stmt->fetch();
if (!$employee) { setFlash('danger', 'Không tìm thấy nhân viên.'); redirect('admin/employees/index.php'); }
$values = ['ho_ten' => trim((string)($_POST['ho_ten'] ?? $employee['ho_ten'])), 'so_dien_thoai' => trim((string)($_POST['so_dien_thoai'] ?? $employee['so_dien_thoai'])), 'chuc_vu' => trim((string)($_POST['chuc_vu'] ?? $employee['chuc_vu'])), 'trang_thai' => (string)($_POST['trang_thai'] ?? $employee['trang_thai'])];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nameLength = function_exists('mb_strlen') ? mb_strlen($values['ho_ten']) : strlen($values['ho_ten']);
    if (!verifyCsrfToken()) $errors[] = 'Phiên làm việc hết hạn. Hãy tải lại trang.';
    if ($nameLength < 2 || $nameLength > 120) $errors[] = 'Họ tên cần từ 2 đến 120 ký tự.';
    if (!preg_match('/^[0-9+() .-]{9,20}$/', $values['so_dien_thoai'])) $errors[] = 'Số điện thoại chưa hợp lệ.';
    if ($values['chuc_vu'] === '' || strlen($values['chuc_vu']) > 80) $errors[] = 'Vui lòng nhập chức vụ không quá 80 ký tự.';
    if (!in_array($values['trang_thai'], ['0', '1'], true)) $errors[] = 'Trạng thái làm việc không hợp lệ.';
    if (!$errors) {
        try {
            $update = $pdo->prepare('UPDATE NHAN_VIEN SET ho_ten = :name, so_dien_thoai = :phone, chuc_vu = :position, trang_thai = :status WHERE ma_nv = :id');
            $update->execute(['name' => $values['ho_ten'], 'phone' => $values['so_dien_thoai'], 'position' => $values['chuc_vu'], 'status' => (int)$values['trang_thai'], 'id' => $id]);
            setFlash('success', 'Đã cập nhật hồ sơ và trạng thái nhân viên.');
            redirect('admin/employees/index.php');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $errors[] = 'Không thể cập nhật nhân viên lúc này.';
        }
    }
}
$pageTitle = 'Sửa nhân viên';
require __DIR__ . '/../../includes/header.php';
?>
<div class="panel-card"><h1 class="panel-title">Sửa nhân viên NV<?= e(str_pad((string)$id, 4, '0', STR_PAD_LEFT)) ?></h1><?php foreach ($errors as $message): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endforeach; ?>
<form method="post" class="needs-validation" novalidate><?= csrfField() ?><input type="hidden" name="ma_nv" value="<?= e($id) ?>">
    <div class="mb-3"><label class="form-label" for="ho_ten">Họ và tên</label><input class="form-control" id="ho_ten" name="ho_ten" maxlength="120" value="<?= e($values['ho_ten']) ?>" required></div>
    <div class="mb-3"><label class="form-label" for="so_dien_thoai">Số điện thoại</label><input class="form-control" id="so_dien_thoai" name="so_dien_thoai" inputmode="tel" pattern="[0-9+() .-]{9,20}" value="<?= e($values['so_dien_thoai']) ?>" required></div>
    <div class="mb-3"><label class="form-label" for="chuc_vu">Chức vụ</label><input class="form-control" id="chuc_vu" name="chuc_vu" maxlength="80" value="<?= e($values['chuc_vu']) ?>" required></div>
    <div class="mb-3"><label class="form-label" for="trang_thai">Trạng thái làm việc</label><select class="form-select" id="trang_thai" name="trang_thai"><option value="1" <?= $values['trang_thai'] === '1' ? 'selected' : '' ?>>Đang làm</option><option value="0" <?= $values['trang_thai'] === '0' ? 'selected' : '' ?>>Nghỉ</option></select></div>
    <button class="btn btn-primary" type="submit">Lưu thay đổi</button> <a class="btn btn-light" href="<?= e(BASE_URL) ?>/admin/employees/index.php">Quay lại</a>
</form></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
