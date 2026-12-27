<?php
/** Danh sách khách hàng, tìm theo tên/số điện thoại và phân trang. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin', 'nhanvien');
$pdo = getPDO();
$search = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$like = '%' . $search . '%';
$count = $pdo->prepare('SELECT COUNT(*) FROM KHACH_HANG WHERE ho_ten LIKE :name OR so_dien_thoai LIKE :phone');
$count->execute(['name' => $like, 'phone' => $like]);
$total = (int)$count->fetchColumn();
$pageCount = max(1, (int)ceil($total / $perPage));
$page = min($page, $pageCount);
$offset = ($page - 1) * $perPage;
$stmt = $pdo->prepare('SELECT ma_kh, ho_ten, so_dien_thoai, dia_chi, email, ngay_tao FROM KHACH_HANG WHERE ho_ten LIKE :name OR so_dien_thoai LIKE :phone ORDER BY ma_kh DESC LIMIT :limit OFFSET :offset');
$stmt->bindValue(':name', $like, PDO::PARAM_STR);
$stmt->bindValue(':phone', $like, PDO::PARAM_STR);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$customers = $stmt->fetchAll();
$pageTitle = 'Quản lý khách hàng';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div><h1 class="h4 mb-1">Khách hàng</h1><div class="text-secondary small">Có <?= e($total) ?> khách hàng</div></div>
    <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/customers/add.php"><i class="bi bi-person-plus me-2"></i>Thêm khách hàng</a>
</div>
<form method="get" class="row g-2 mb-3">
    <div class="col-sm-8 col-md-5"><input class="form-control" name="q" data-customer-search value="<?= e($search) ?>" placeholder="Tìm theo tên hoặc số điện thoại"><div class="form-text">Gõ để lọc trang hiện tại, hoặc bấm Tìm kiếm để tra toàn bộ danh sách.</div></div>
    <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Tìm kiếm</button><a class="btn btn-light" href="<?= e(BASE_URL) ?>/admin/customers/index.php">Xóa lọc</a></div>
</form>
<div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Mã khách</th><th>Họ tên</th><th>Số điện thoại</th><th>Email</th><th>Ngày tạo</th><th class="text-end">Thao tác</th></tr></thead>
    <tbody>
    <?php if (!$customers): ?><tr><td colspan="6" class="text-center text-secondary py-4">Chưa có khách hàng phù hợp.</td></tr><?php endif; ?>
    <?php foreach ($customers as $customer): ?>
        <tr data-customer-row>
            <td>KH<?= e(str_pad((string)$customer['ma_kh'], 4, '0', STR_PAD_LEFT)) ?></td><td class="fw-semibold"><?= e($customer['ho_ten']) ?></td>
            <td><?= e($customer['so_dien_thoai']) ?></td><td><?= e($customer['email'] ?: '—') ?></td><td><?= e(formatDate($customer['ngay_tao'], 'd/m/Y')) ?></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/admin/customers/history.php?id=<?= e($customer['ma_kh']) ?>">Lịch sử</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/admin/customers/edit.php?id=<?= e($customer['ma_kh']) ?>">Sửa</a>
                <?php if (currentUser()['role'] === 'admin'): ?>
                    <form class="d-inline" action="<?= e(BASE_URL) ?>/admin/customers/delete.php" method="post" onsubmit="return confirm('Xóa khách hàng này? Chỉ khách chưa có đơn hàng mới được xóa.')">
                        <?= csrfField() ?><input type="hidden" name="ma_kh" value="<?= e($customer['ma_kh']) ?>"><input type="hidden" name="q" value="<?= e($search) ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if ($customers): ?><tr data-customer-filter-empty hidden><td colspan="6" class="text-center text-secondary py-4">Không có khách hàng khớp trên trang này. Bấm Tìm kiếm để tra toàn bộ dữ liệu.</td></tr><?php endif; ?>
    </tbody>
</table></div>
<script src="<?= e(BASE_URL) ?>/assets/js/customers.js"></script>
<?php if ($pageCount > 1): ?><nav class="mt-3" aria-label="Phân trang khách hàng"><ul class="pagination justify-content-end">
    <?php for ($p = 1; $p <= $pageCount; $p++): ?><li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="?q=<?= rawurlencode($search) ?>&page=<?= $p ?>"><?= $p ?></a></li><?php endfor; ?>
</ul></nav><?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
