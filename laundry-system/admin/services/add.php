<?php
/** Thêm dịch vụ; lưu giá dạng số tiền không âm. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$errors = [];
$values = ['ten_dv' => '', 'mo_ta' => '', 'don_gia' => '', 'don_vi_tinh' => 'kg'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $_) $values[$key] = trim((string)($_POST[$key] ?? ''));
    $nameLength = function_exists('mb_strlen') ? mb_strlen($values['ten_dv']) : strlen($values['ten_dv']);
    $price = filter_var($values['don_gia'], FILTER_VALIDATE_FLOAT);
    if (!verifyCsrfToken()) $errors[] = 'Phiên làm việc hết hạn. Hãy tải lại trang.';
    if ($nameLength < 2 || $nameLength > 120) $errors[] = 'Tên dịch vụ cần từ 2 đến 120 ký tự.';
    if ($price === false || $price < 0 || $price > 9999999999.99) $errors[] = 'Đơn giá phải là số không âm hợp lệ.';
    if ($values['don_vi_tinh'] === '' || strlen($values['don_vi_tinh']) > 30) $errors[] = 'Vui lòng nhập đơn vị tính không quá 30 ký tự.';
    if (!$errors) {
        try {
            $stmt = getPDO()->prepare('INSERT INTO DICH_VU (ten_dv, mo_ta, don_gia, don_vi_tinh, trang_thai) VALUES (:name, :description, :price, :unit, 1)');
            $stmt->execute(['name' => $values['ten_dv'], 'description' => $values['mo_ta'] ?: null, 'price' => $price, 'unit' => $values['don_vi_tinh']]);
            setFlash('success', 'Đã thêm dịch vụ mới.');
            redirect('admin/services/index.php');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $errors[] = 'Không thể thêm dịch vụ lúc này.';
        }
    }
}
$pageTitle = 'Thêm dịch vụ';
require __DIR__ . '/../../includes/header.php';
?>
<div class="panel-card"><h1 class="panel-title">Thêm dịch vụ</h1><?php foreach ($errors as $message): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endforeach; ?>
<form method="post" class="needs-validation" novalidate><?= csrfField() ?>
    <div class="mb-3"><label class="form-label" for="ten_dv">Tên dịch vụ</label><input class="form-control" id="ten_dv" name="ten_dv" maxlength="120" value="<?= e($values['ten_dv']) ?>" required></div>
    <div class="mb-3"><label class="form-label" for="mo_ta">Mô tả</label><textarea class="form-control" id="mo_ta" name="mo_ta" rows="3"><?= e($values['mo_ta']) ?></textarea></div>
    <div class="row g-3"><div class="col-md-6"><label class="form-label" for="don_gia">Đơn giá (₫)</label><input class="form-control" type="number" min="0" step="1000" id="don_gia" name="don_gia" value="<?= e($values['don_gia']) ?>" required></div><div class="col-md-6"><label class="form-label" for="don_vi_tinh">Đơn vị tính</label><input class="form-control" id="don_vi_tinh" name="don_vi_tinh" maxlength="30" value="<?= e($values['don_vi_tinh']) ?>" required></div></div>
    <div class="mt-3"><button class="btn btn-primary" type="submit">Lưu dịch vụ</button> <a class="btn btn-light" href="<?= e(BASE_URL) ?>/admin/services/index.php">Hủy</a></div>
</form></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
