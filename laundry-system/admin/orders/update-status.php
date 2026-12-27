<?php
/** Chỉ chuyển đơn đúng một bước kế tiếp, gắn nhân viên đang thao tác. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin', 'nhanvien');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    setFlash('danger', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
    redirect('admin/orders/index.php');
}
$id = filter_var($_POST['ma_dh'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { setFlash('danger', 'Mã đơn hàng không hợp lệ.'); redirect('admin/orders/index.php'); }
$user = currentUser();
$employeeId = (int)($user['employee_id'] ?? 0);
if ($user['role'] === 'nhanvien' && $employeeId < 1) {
    setFlash('danger', 'Tài khoản nhân viên chưa được gắn với hồ sơ nhân viên.');
    redirect('admin/orders/detail.php?id=' . $id);
}
$pdo = getPDO();
try {
    $pdo->beginTransaction();
    $lock = $pdo->prepare('SELECT ma_tt, ma_kh FROM DON_HANG WHERE ma_dh = :id FOR UPDATE');
    $lock->execute(['id' => $id]);
    $lockedOrder = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$lockedOrder) {
        $pdo->rollBack();
        setFlash('danger', 'Không tìm thấy đơn hàng.');
        redirect('admin/orders/index.php');
    }
    $currentStatus = (int)$lockedOrder['ma_tt'];
    if ($currentStatus >= 7) {
        $pdo->rollBack();
        setFlash('info', 'Đơn hàng đã ở bước cuối.');
        redirect('admin/orders/detail.php?id=' . $id);
    }
    $nextStatus = $currentStatus + 1;
    if ($employeeId > 0) {
        $stmt = $pdo->prepare('UPDATE DON_HANG SET ma_tt = :next_status, ma_nv = :employee_id WHERE ma_dh = :id AND ma_tt = :current_status');
        $stmt->execute(['next_status' => $nextStatus, 'employee_id' => $employeeId, 'id' => $id, 'current_status' => $currentStatus]);
    } else {
        $stmt = $pdo->prepare('UPDATE DON_HANG SET ma_tt = :next_status WHERE ma_dh = :id AND ma_tt = :current_status');
        $stmt->execute(['next_status' => $nextStatus, 'id' => $id, 'current_status' => $currentStatus]);
    }
    if ($stmt->rowCount() !== 1) throw new RuntimeException('Trạng thái đơn vừa thay đổi.');
    $history = $pdo->prepare('INSERT INTO LICH_SU_TRANG_THAI (ma_dh, ma_tt, ma_tk, ghi_chu) VALUES (:order_id, :status, :account_id, :note)');
    $history->execute([
        'order_id' => $id,
        'status' => $nextStatus,
        'account_id' => (int)($user['id'] ?? 0),
        'note' => 'Trạng thái được cập nhật bởi nhân viên tiệm.',
    ]);
    if ($nextStatus === 6) {
        $notification = $pdo->prepare(
            "INSERT IGNORE INTO THONG_BAO (ma_kh, ma_dh, tieu_de, noi_dung, da_doc)
             VALUES (:customer_id, :order_id, 'Đơn hàng đã hoàn thành', :message, 0)"
        );
        $notification->execute([
            'customer_id' => (int)$lockedOrder['ma_kh'],
            'order_id' => $id,
            'message' => 'Đơn ' . orderCode($id) . ' đã hoàn tất và sẵn sàng nhận tại tiệm.',
        ]);
    }
    $pdo->commit();
    setFlash('success', 'Đã chuyển đơn ' . orderCode($id) . ' sang bước tiếp theo.');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($exception->getMessage());
    setFlash('danger', 'Không thể cập nhật trạng thái đơn hàng.');
}
redirect('admin/orders/detail.php?id=' . $id);
