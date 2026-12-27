<?php
/** Cập nhật hồ sơ khách hàng. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin', 'nhanvien');
$id = filter_var($_GET['id'] ?? $_POST['ma_kh'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { setFlash('danger', 'Mã khách hàng không hợp lệ.'); redirect('admin/customers/index.php'); }
$pdo = getPDO();
$stmt = $pdo->prepare('SELECT ma_kh, ho_ten, so_dien_thoai, dia_chi, email FROM KHACH_HANG WHERE ma_kh = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$customer = $stmt->fetch();
if (!$customer) { setFlash('danger', 'Không tìm thấy khách hàng.'); redirect('admin/customers/index.php'); }
$values = [
    'ho_ten' => trim((string)($_POST['ho_ten'] ?? $customer['ho_ten'])),
    'so_dien_thoai' => trim((string)($_POST['so_dien_thoai'] ?? $customer['so_dien_thoai'])),
    'dia_chi' => trim((string)($_POST['dia_chi'] ?? $customer['dia_chi'])),
    'email' => trim((string)($_POST['email'] ?? $customer['email'] ?? '')),
];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nameLength = function_exists('mb_strlen') ? mb_strlen($values['ho_ten']) : strlen($values['ho_ten']);
    if (!verifyCsrfToken()) $errors[] = 'Phiên làm việc hết hạn. Hãy tải lại trang.';
    if ($nameLength < 2 || $nameLength > 120) $errors[] = 'Họ tên cần từ 2 đến 120 ký tự.';
    if (!preg_match('/^[0-9+() .-]{9,20}$/', $values['so_dien_thoai'])) $errors[] = 'Số điện thoại chưa hợp lệ.';
    if (strlen($values['dia_chi']) > 255) $errors[] = 'Địa chỉ không được quá 255 ký tự.';
    if ($values['email'] !== '' && (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 150)) $errors[] = 'Email chưa đúng định dạng hoặc vượt quá 150 ký tự.';
    if (!$errors) {
        try {
            $update = $pdo->prepare('UPDATE KHACH_HANG SET ho_ten = :name, so_dien_thoai = :phone, dia_chi = :address, email = :email WHERE ma_kh = :id');
            $update->execute(['name' => $values['ho_ten'], 'phone' => $values['so_dien_thoai'], 'address' => $values['dia_chi'], 'email' => $values['email'] ?: null, 'id' => $id]);
            setFlash('success', 'Đã cập nhật hồ sơ khách hàng.');
            redirect('admin/customers/index.php');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $errors[] = 'Không thể cập nhật khách hàng. Hãy kiểm tra kết nối cơ sở dữ liệu.';
        }
    }
}
$pageTitle = 'Sửa khách hàng';
require __DIR__ . '/../../includes/header.php';
?>
<div class="panel-card"><h1 class="panel-title">Sửa khách hàng KH<?= e(str_pad((string)$id, 4, '0', STR_PAD_LEFT)) ?></h1>
    <?php foreach ($errors as $message): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endforeach; ?>
    <form method="post" class="needs-validation" novalidate><?= csrfField() ?><input type="hidden" name="ma_kh" value="<?= e($id) ?>">
        <div class="mb-3"><label class="form-label" for="ho_ten">Họ và tên</label><input class="form-control" id="ho_ten" name="ho_ten" maxlength="120" value="<?= e($values['ho_ten']) ?>" required></div>
        <div class="mb-3"><label class="form-label" for="so_dien_thoai">Số điện thoại</label><input class="form-control" id="so_dien_thoai" name="so_dien_thoai" inputmode="tel" pattern="[0-9+() .-]{9,20}" value="<?= e($values['so_dien_thoai']) ?>" required></div>
        <div class="mb-3"><label class="form-label" for="dia_chi">Địa chỉ</label><input class="form-control" id="dia_chi" name="dia_chi" maxlength="255" value="<?= e($values['dia_chi']) ?>"></div>
        <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" maxlength="150" value="<?= e($values['email']) ?>"></div>
        <button class="btn btn-primary" type="submit">Lưu thay đổi</button><a class="btn btn-light" href="<?= e(BASE_URL) ?>/admin/customers/index.php">Quay lại</a>
    </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
