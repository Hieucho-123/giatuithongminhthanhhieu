<?php
/** Danh sách tài khoản và thao tác khóa/mở khóa, chỉ dành cho quản trị viên. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$pdo = getPDO();
$search = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;
$like = '%' . $search . '%';
$count = $pdo->prepare(
    'SELECT COUNT(*) FROM TAI_KHOAN tk
     LEFT JOIN KHACH_HANG kh ON kh.ma_kh = tk.ma_kh
     LEFT JOIN NHAN_VIEN nv ON nv.ma_nv = tk.ma_nv
     WHERE :search = \'\' OR tk.ten_dang_nhap LIKE :username OR kh.ho_ten LIKE :customer OR nv.ho_ten LIKE :employee'
);
$count->execute(['search' => $search, 'username' => $like, 'customer' => $like, 'employee' => $like]);
$total = (int)$count->fetchColumn();
$pageCount = max(1, (int)ceil($total / $perPage));
$page = min($page, $pageCount);
$offset = ($page - 1) * $perPage;
$stmt = $pdo->prepare(
    'SELECT tk.ma_tk, tk.ten_dang_nhap, tk.vai_tro, tk.trang_thai,
            COALESCE(kh.ho_ten, nv.ho_ten, \'—\') AS ho_ten
     FROM TAI_KHOAN tk
     LEFT JOIN KHACH_HANG kh ON kh.ma_kh = tk.ma_kh
     LEFT JOIN NHAN_VIEN nv ON nv.ma_nv = tk.ma_nv
     WHERE :search = \'\' OR tk.ten_dang_nhap LIKE :username OR kh.ho_ten LIKE :customer OR nv.ho_ten LIKE :employee
     ORDER BY tk.ma_tk DESC LIMIT :limit OFFSET :offset'
);
$stmt->bindValue(':search', $search, PDO::PARAM_STR);
$stmt->bindValue(':username', $like, PDO::PARAM_STR);
$stmt->bindValue(':customer', $like, PDO::PARAM_STR);
$stmt->bindValue(':employee', $like, PDO::PARAM_STR);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$accounts = $stmt->fetchAll();
$roleNames = ['admin' => 'Quản trị viên', 'nhanvien' => 'Nhân viên', 'khachhang' => 'Khách hàng'];
$pageTitle = 'Quản lý tài khoản';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div><h1 class="h4 mb-1">Danh sách tài khoản</h1><div class="text-secondary small">Có <?= e($total) ?> tài khoản</div></div>
    <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/accounts/add.php"><i class="bi bi-person-plus me-2"></i>Thêm tài khoản</a>
</div>
<form class="row g-2 mb-3" method="get">
    <div class="col-sm-8 col-md-5"><input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Tìm tên đăng nhập hoặc họ tên"></div>
    <div class="col-auto"><button class="btn btn-outline-primary">Tìm kiếm</button><a class="btn btn-light" href="<?= e(BASE_URL) ?>/admin/accounts/index.php">Xóa lọc</a></div>
</form>
<div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Mã</th><th>Tên đăng nhập</th><th>Họ tên</th><th>Vai trò</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
    <tbody>
    <?php if (!$accounts): ?><tr><td colspan="6" class="text-center text-secondary py-4">Chưa có tài khoản phù hợp.</td></tr><?php endif; ?>
    <?php foreach ($accounts as $account): ?>
        <tr>
            <td>TK<?= e(str_pad((string)$account['ma_tk'], 4, '0', STR_PAD_LEFT)) ?></td>
            <td class="fw-semibold"><?= e($account['ten_dang_nhap']) ?></td><td><?= e($account['ho_ten']) ?></td>
            <td><?= e($roleNames[$account['vai_tro']] ?? $account['vai_tro']) ?></td>
            <td><span class="badge <?= (int)$account['trang_thai'] === 1 ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= (int)$account['trang_thai'] === 1 ? 'Đang hoạt động' : 'Đã khóa' ?></span></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/admin/accounts/edit.php?id=<?= e($account['ma_tk']) ?>"><i class="bi bi-pencil-square"></i> Sửa / đặt lại mật khẩu</a>
                <form class="d-inline" action="<?= e(BASE_URL) ?>/admin/accounts/toggle.php" method="post" onsubmit="return confirm('Bạn có chắc muốn đổi trạng thái tài khoản này?')">
                    <?= csrfField() ?><input type="hidden" name="ma_tk" value="<?= e($account['ma_tk']) ?>">
                    <button class="btn btn-sm <?= (int)$account['trang_thai'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>" type="submit"><?= (int)$account['trang_thai'] === 1 ? 'Khóa' : 'Mở khóa' ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php if ($pageCount > 1): ?><nav class="mt-3" aria-label="Phân trang tài khoản"><ul class="pagination justify-content-end">
    <?php for ($p = 1; $p <= $pageCount; $p++): ?><li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="?q=<?= rawurlencode($search) ?>&page=<?= $p ?>"><?= $p ?></a></li><?php endfor; ?>
</ul></nav><?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
