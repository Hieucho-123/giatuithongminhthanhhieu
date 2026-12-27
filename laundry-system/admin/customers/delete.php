<?php
/** Chỉ xóa khách chưa có đơn; xóa liên kết tài khoản cùng giao dịch. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    setFlash('danger', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
    redirect('admin/customers/index.php');
}
$id = filter_var($_POST['ma_kh'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { setFlash('danger', 'Mã khách hàng không hợp lệ.'); redirect('admin/customers/index.php'); }
$pdo = getPDO();
try {
    $pdo->beginTransaction();
    $lock = $pdo->prepare('SELECT ma_kh FROM KHACH_HANG WHERE ma_kh = :id FOR UPDATE');
    $lock->execute(['id' => $id]);
    if (!$lock->fetch()) {
        $pdo->rollBack();
        setFlash('warning', 'Không tìm thấy khách hàng.');
        redirect('admin/customers/index.php');
    }
    $orders = $pdo->prepare('SELECT COUNT(*) FROM DON_HANG WHERE ma_kh = :id');
    $orders->execute(['id' => $id]);
    if ((int)$orders->fetchColumn() > 0) {
        $pdo->rollBack();
        setFlash('warning', 'Không thể xóa khách hàng vì khách vẫn còn đơn hàng.');
        redirect('admin/customers/index.php?q=' . rawurlencode((string)($_POST['q'] ?? '')));
    }
    $account = $pdo->prepare('DELETE FROM TAI_KHOAN WHERE ma_kh = :id');
    $account->execute(['id' => $id]);
    $delete = $pdo->prepare('DELETE FROM KHACH_HANG WHERE ma_kh = :id');
    $delete->execute(['id' => $id]);
    $pdo->commit();
    setFlash('success', 'Đã xóa khách hàng.');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($exception->getMessage());
    setFlash('danger', 'Không thể xóa khách hàng vì dữ liệu đang được sử dụng.');
}
redirect('admin/customers/index.php');
