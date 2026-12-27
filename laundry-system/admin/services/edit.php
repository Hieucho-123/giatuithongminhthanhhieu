<?php
/** Sửa tên, mô tả, đơn giá và đơn vị tính của dịch vụ. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$id = filter_var($_GET['id'] ?? $_POST['ma_dv'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { setFlash('danger', 'Mã dịch vụ không hợp lệ.'); redirect('admin/services/index.php'); }
$pdo = getPDO();
$stmt = $pdo->prepare('SELECT ma_dv, ten_dv, mo_ta, don_gia, don_vi_tinh, trang_thai FROM DICH_VU WHERE ma_dv = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$service = $stmt->fetch();
if (!$service) { setFlash('danger', 'Không tìm thấy dịch vụ.'); redirect('admin/services/index.php'); }
$values = ['ten_dv' => trim((string)($_POST['ten_dv'] ?? $service['ten_dv'])), 'mo_ta' => trim((string)($_POST['mo_ta'] ?? $service['mo_ta'] ?? '')), 'don_gia' => trim((string)($_POST['don_gia'] ?? $service['don_gia'])), 'don_vi_tinh' => trim((string)($_POST['don_vi_tinh'] ?? $service['don_vi_tinh']))];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nameLength = function_exists('mb_strlen') ? mb_strlen($values['ten_dv']) : strlen($values['ten_dv']);
    $price = filter_var($values['don_gia'], FILTER_VALIDATE_FLOAT);
    if (!verifyCsrfToken()) $errors[] = 'Phiên làm việc hết hạn. Hãy tải lại trang.';
    if ($nameLength < 2 || $nameLength > 120) $errors[] = 'Tên dịch vụ cần từ 2 đến 120 ký tự.';
    if ($price === false || $price < 0 || $price > 9999999999.99) $errors[] = 'Đơn giá phải là số không âm hợp lệ.';
    if ($values['don_vi_tinh'] === '' || strlen($values['don_vi_tinh']) > 30) $errors[] = 'Vui lòng nhập đơn vị tính không quá 30 ký tự.';
    if (!$errors) {
        try {
            $update = $pdo->prepare('UPDATE DICH_VU SET ten_dv = :name, mo_ta = :description, don_gia = :price, don_vi_tinh = :unit WHERE ma_dv = :id');
            $update->execute(['name' => $values['ten_dv'], 'description' => $values['mo_ta'] ?: null, 'price' => $price, 'unit' => $values['don_vi_tinh'], 'id' => $id]);
            setFlash('success', 'Đã cập nhật thông tin dịch vụ.');
            redirect('admin/services/index.php');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $errors[] = 'Không thể cập nhật dịch vụ lúc này.';
        }
    }
}
$pageTitle = 'Sửa dịch vụ';
require __DIR__ . '/../../includes/header.php';
?>
<div class="panel-card"><h1 class="panel-title">Sửa dịch vụ DV<?= e(str_pad((string)$id, 4, '0', STR_PAD_LEFT)) ?></h1><?php foreach ($errors as $message): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endforeach; ?>
<form method="post" class="needs-validation" novalidate><?= csrfField() ?><input type="hidden" name="ma_dv" value="<?= e($id) ?>">
    <div class="mb-3"><label class="form-label" for="ten_dv">Tên dịch vụ</label><input class="form-control" id="ten_dv" name="ten_dv" maxlength="120" value="<?= e($values['ten_dv']) ?>" required></div>
    <div class="mb-3"><label class="form-label" for="mo_ta">Mô tả</label><textarea class="form-control" id="mo_ta" name="mo_ta" rows="3"><?= e($values['mo_ta']) ?></textarea></div>
    <div class="row g-3"><div class="col-md-6"><label class="form-label" for="don_gia">Đơn giá (₫)</label><input class="form-control" type="number" min="0" step="1000" id="don_gia" name="don_gia" value="<?= e($values['don_gia']) ?>" required></div><div class="col-md-6"><label class="form-label" for="don_vi_tinh">Đơn vị tính</label><input class="form-control" id="don_vi_tinh" name="don_vi_tinh" maxlength="30" value="<?= e($values['don_vi_tinh']) ?>" required></div></div>
    <div class="mt-3"><button class="btn btn-primary" type="submit">Lưu thay đổi</button> <a class="btn btn-light" href="<?= e(BASE_URL) ?>/admin/services/index.php">Quay lại</a></div>
</form></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
