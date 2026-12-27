<?php
/** Quản lý thông tin tiệm trong settings.json, không cần thêm bảng dữ liệu. */
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$file = __DIR__ . '/../../config/settings.json';
$saved = getShopSettings();
$settings = [
    'ten_tiem' => (string)($saved['ten_tiem'] ?? APP_NAME),
    'dia_chi' => (string)($saved['dia_chi'] ?? ''),
    'so_dien_thoai' => (string)($saved['so_dien_thoai'] ?? ''),
    'so_gio_canh_bao_tre' => (string)($saved['so_gio_canh_bao_tre'] ?? 24),
];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['ten_tiem', 'dia_chi', 'so_dien_thoai', 'so_gio_canh_bao_tre'] as $key) {
        $settings[$key] = trim((string)($_POST[$key] ?? ''));
    }
    $nameLength = function_exists('mb_strlen') ? mb_strlen($settings['ten_tiem']) : strlen($settings['ten_tiem']);
    if (!verifyCsrfToken()) $errors[] = 'Phiên làm việc đã hết hạn. Hãy tải lại trang.';
    if ($nameLength < 2 || $nameLength > 150) $errors[] = 'Tên tiệm cần từ 2 đến 150 ký tự.';
    if (strlen($settings['dia_chi']) > 255) $errors[] = 'Địa chỉ không được vượt quá 255 ký tự.';
    if (!preg_match('/^[0-9+() .-]{8,20}$/', $settings['so_dien_thoai'])) $errors[] = 'Số điện thoại tiệm chưa hợp lệ.';
    $hours = filter_var($settings['so_gio_canh_bao_tre'], FILTER_VALIDATE_INT);
    if ($hours === false || $hours < 0 || $hours > 720) $errors[] = 'Số giờ cảnh báo cần từ 0 đến 720.';

    if (!$errors) {
        $settings['so_gio_canh_bao_tre'] = $hours;
        $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json !== false && file_put_contents($file, $json . PHP_EOL, LOCK_EX) !== false) {
            setFlash('success', 'Đã lưu thông tin và ngưỡng cảnh báo của tiệm.');
            redirect('admin/settings/index.php');
        }
        $errors[] = 'Không thể ghi config/settings.json. Hãy kiểm tra quyền ghi của thư mục config.';
    }
}
$pageTitle = 'Cài đặt tiệm';
require __DIR__ . '/../../includes/header.php';
?>
<div class="panel-card"><h1 class="panel-title">Thông tin tiệm</h1><p class="text-secondary">Các giá trị được lưu trực tiếp vào tệp cấu hình JSON của dự án.</p>
    <?php foreach ($errors as $message): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endforeach; ?>
    <form method="post" class="needs-validation" novalidate><?= csrfField() ?>
        <div class="mb-3"><label class="form-label" for="ten_tiem">Tên tiệm</label><input class="form-control" id="ten_tiem" name="ten_tiem" maxlength="150" value="<?= e($settings['ten_tiem']) ?>" required></div>
        <div class="mb-3"><label class="form-label" for="dia_chi">Địa chỉ</label><input class="form-control" id="dia_chi" name="dia_chi" maxlength="255" value="<?= e($settings['dia_chi']) ?>"></div>
        <div class="row g-3"><div class="col-md-6"><label class="form-label" for="so_dien_thoai">Số điện thoại</label><input class="form-control" id="so_dien_thoai" name="so_dien_thoai" inputmode="tel" pattern="[0-9+() .-]{8,20}" value="<?= e($settings['so_dien_thoai']) ?>" required></div><div class="col-md-6"><label class="form-label" for="so_gio_canh_bao_tre">Cảnh báo khi quá hẹn (giờ)</label><input class="form-control" type="number" id="so_gio_canh_bao_tre" name="so_gio_canh_bao_tre" min="0" max="720" step="1" value="<?= e($settings['so_gio_canh_bao_tre']) ?>" required><div class="form-text">Đơn chưa giao sẽ được báo khi đã quá giờ hẹn ít nhất bằng mức này.</div></div></div>
        <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-save me-2"></i>Lưu cài đặt</button>
    </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
