<?php
/** Khóa hoặc mở khóa một tài khoản bằng yêu cầu POST có CSRF. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    setFlash('danger', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
    redirect('admin/accounts/index.php');
}
$id = filter_var($_POST['ma_tk'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { setFlash('danger', 'Mã tài khoản không hợp lệ.'); redirect('admin/accounts/index.php'); }
if ((int)$id === (int)currentUser()['id']) { setFlash('warning', 'Bạn không thể khóa tài khoản đang sử dụng.'); redirect('admin/accounts/index.php'); }
$pdo = getPDO();
$stmt = $pdo->prepare('UPDATE TAI_KHOAN SET trang_thai = CASE WHEN trang_thai = 1 THEN 0 ELSE 1 END WHERE ma_tk = :id');
$stmt->execute(['id' => $id]);
if ($stmt->rowCount() < 1) setFlash('warning', 'Không tìm thấy tài khoản hoặc trạng thái không thay đổi.');
else setFlash('success', 'Đã cập nhật trạng thái tài khoản.');
redirect('admin/accounts/index.php');
