<?php
/** Danh sách thông báo hoàn thành đơn của khách hàng hiện tại. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('khachhang');

$customerId = (int)(currentUser()['customer_id'] ?? 0);
$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        setFlash('danger', 'Phiên làm việc đã hết hạn. Hãy tải lại trang.');
        redirect('customer/notifications.php');
    }
    if (($_POST['action'] ?? '') === 'mark_all_read') {
        $update = $pdo->prepare('UPDATE THONG_BAO SET da_doc = 1 WHERE ma_kh = :customer_id AND da_doc = 0');
        $update->execute(['customer_id' => $customerId]);
        setFlash('success', 'Đã đánh dấu các thông báo là đã đọc.');
    } else {
        $notificationId = filter_var($_POST['ma_tb'] ?? null, FILTER_VALIDATE_INT);
        if ($notificationId && $notificationId > 0) {
            $update = $pdo->prepare('UPDATE THONG_BAO SET da_doc = 1 WHERE ma_tb = :id AND ma_kh = :customer_id');
            $update->execute(['id' => $notificationId, 'customer_id' => $customerId]);
        }
        setFlash('success', 'Đã cập nhật thông báo.');
    }
    redirect('customer/notifications.php');
}

$query = $pdo->prepare(
    'SELECT tb.ma_tb, tb.ma_dh, tb.tieu_de, tb.noi_dung, tb.da_doc, tb.ngay_tao,
            tt.ten_trang_thai
     FROM THONG_BAO tb
     JOIN DON_HANG dh ON dh.ma_dh = tb.ma_dh AND dh.ma_kh = tb.ma_kh
     JOIN TRANG_THAI tt ON tt.ma_tt = dh.ma_tt
     WHERE tb.ma_kh = :customer_id
     ORDER BY tb.da_doc ASC, tb.ngay_tao DESC'
);
$query->execute(['customer_id' => $customerId]);
$notifications = $query->fetchAll();
$unreadQuery = $pdo->prepare('SELECT COUNT(*) FROM THONG_BAO WHERE ma_kh = :customer_id AND da_doc = 0');
$unreadQuery->execute(['customer_id' => $customerId]);
$unreadCount = (int)$unreadQuery->fetchColumn();

$pageTitle = 'Thông báo';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="h4 mb-1">Thông báo</h1><p class="text-secondary mb-0"><?= e($unreadCount) ?> thông báo chưa đọc</p></div>
    <?php if ($unreadCount > 0): ?><form method="post"><?= csrfField() ?><input type="hidden" name="action" value="mark_all_read"><button class="btn btn-outline-primary" type="submit">Đánh dấu tất cả đã đọc</button></form><?php endif; ?>
</div>
<div class="panel-card">
    <?php if (!$notifications): ?>
        <p class="text-secondary mb-0">Bạn chưa có thông báo nào.</p>
    <?php else: ?>
        <div class="list-group list-group-flush">
            <?php foreach ($notifications as $notice): ?>
                <article class="list-group-item px-0">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-semibold"><?= e($notice['tieu_de']) ?> · <?= e(orderCode($notice['ma_dh'])) ?><?php if ((int)$notice['da_doc'] === 0): ?> <span class="badge text-bg-primary">Mới</span><?php endif; ?></div>
                            <p class="text-secondary mb-1"><?= e($notice['noi_dung']) ?></p>
                            <small class="text-secondary"><?= e(formatDate($notice['ngay_tao'])) ?> · Trạng thái hiện tại: <?= e($notice['ten_trang_thai']) ?></small>
                        </div>
                        <div class="d-flex gap-2">
                            <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/customer/track-order.php?id=<?= e($notice['ma_dh']) ?>">Theo dõi đơn</a>
                            <?php if ((int)$notice['da_doc'] === 0): ?>
                                <form method="post"><?= csrfField() ?><input type="hidden" name="ma_tb" value="<?= e($notice['ma_tb']) ?>"><button class="btn btn-sm btn-outline-secondary" type="submit">Đã đọc</button></form>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
