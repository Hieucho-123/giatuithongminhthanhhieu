<?php
/** Ẩn dịch vụ để giữ nguyên chi tiết đơn cũ; POST có xác nhận và CSRF. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) { setFlash('danger', 'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.'); redirect('admin/services/index.php'); }
$id = filter_var($_POST['ma_dv'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { setFlash('danger', 'Mã dịch vụ không hợp lệ.'); redirect('admin/services/index.php'); }
$stmt = getPDO()->prepare('UPDATE DICH_VU SET trang_thai = CASE WHEN trang_thai = 1 THEN 0 ELSE 1 END WHERE ma_dv = :id');
$stmt->execute(['id' => $id]);
if ($stmt->rowCount() < 1) setFlash('warning', 'Không tìm thấy dịch vụ.');
else setFlash('success', 'Đã cập nhật trạng thái cung cấp dịch vụ.');
redirect('admin/services/index.php');
