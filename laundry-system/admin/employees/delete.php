<?php
/** Xóa hồ sơ và tài khoản nhân viên liên kết; đơn cũ vẫn được giữ. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) { setFlash('danger', 'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.'); redirect('admin/employees/index.php'); }
$id = filter_var($_POST['ma_nv'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { setFlash('danger', 'Mã nhân viên không hợp lệ.'); redirect('admin/employees/index.php'); }
$pdo = getPDO();
try {
    $pdo->beginTransaction();
    $lock = $pdo->prepare('SELECT ma_nv FROM NHAN_VIEN WHERE ma_nv = :id FOR UPDATE');
    $lock->execute(['id' => $id]);
    if (!$lock->fetch()) {
        $pdo->rollBack();
        setFlash('warning', 'Không tìm thấy nhân viên.');
        redirect('admin/employees/index.php');
    }
    if ((int)(currentUser()['employee_id'] ?? 0) === (int)$id) {
        $pdo->rollBack();
        setFlash('warning', 'Bạn không thể xóa hồ sơ nhân viên đang liên kết với tài khoản mình dùng.');
        redirect('admin/employees/index.php');
    }
    $adminLinks = $pdo->prepare('SELECT COUNT(*) FROM TAI_KHOAN WHERE ma_nv = :id AND vai_tro = \'admin\'');
    $adminLinks->execute(['id' => $id]);
    if ((int)$adminLinks->fetchColumn() > 0) {
        $pdo->rollBack();
        setFlash('warning', 'Hãy gỡ liên kết tài khoản quản trị khỏi hồ sơ này trước khi xóa.');
        redirect('admin/employees/index.php');
    }
    $removeAccounts = $pdo->prepare('DELETE FROM TAI_KHOAN WHERE ma_nv = :id');
    $removeAccounts->execute(['id' => $id]);
    $delete = $pdo->prepare('DELETE FROM NHAN_VIEN WHERE ma_nv = :id');
    $delete->execute(['id' => $id]);
    $pdo->commit();
    setFlash('success', 'Đã xóa nhân viên. Các đơn hàng cũ vẫn được giữ.');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($exception->getMessage());
    setFlash('danger', 'Không thể xóa nhân viên lúc này.');
}
redirect('admin/employees/index.php');
