<?php
/** Danh sách nhân viên và trạng thái đang làm/nghỉ. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$search = trim((string)($_GET['q'] ?? ''));
$like = '%' . $search . '%';
$stmt = getPDO()->prepare('SELECT ma_nv, ho_ten, so_dien_thoai, chuc_vu, trang_thai FROM NHAN_VIEN WHERE ho_ten LIKE :name OR so_dien_thoai LIKE :phone ORDER BY trang_thai DESC, ma_nv DESC');
$stmt->execute(['name' => $like, 'phone' => $like]);
$employees = $stmt->fetchAll();
$pageTitle = 'Quản lý nhân viên';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3"><div><h1 class="h4 mb-1">Nhân viên</h1><div class="text-secondary small">Có <?= e(count($employees)) ?> hồ sơ trong kết quả</div></div><a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/employees/add.php"><i class="bi bi-person-plus me-2"></i>Thêm nhân viên</a></div>
<form class="row g-2 mb-3" method="get"><div class="col-sm-8 col-md-5"><input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Tìm tên hoặc số điện thoại"></div><div class="col-auto"><button class="btn btn-outline-primary">Tìm kiếm</button><a class="btn btn-light" href="<?= e(BASE_URL) ?>/admin/employees/index.php">Xóa lọc</a></div></form>
<div class="table-responsive"><table class="table table-hover"><thead><tr><th>Mã NV</th><th>Họ tên</th><th>Số điện thoại</th><th>Chức vụ</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead><tbody>
<?php if (!$employees): ?><tr><td colspan="6" class="text-center text-secondary py-4">Chưa có nhân viên phù hợp.</td></tr><?php endif; ?>
<?php foreach ($employees as $employee): ?><tr><td>NV<?= e(str_pad((string)$employee['ma_nv'], 4, '0', STR_PAD_LEFT)) ?></td><td class="fw-semibold"><?= e($employee['ho_ten']) ?></td><td><?= e($employee['so_dien_thoai']) ?></td><td><?= e($employee['chuc_vu']) ?></td><td><span class="badge <?= (int)$employee['trang_thai'] === 1 ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= (int)$employee['trang_thai'] === 1 ? 'Đang làm' : 'Nghỉ' ?></span></td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/admin/employees/edit.php?id=<?= e($employee['ma_nv']) ?>">Sửa / đổi trạng thái</a><form class="d-inline" method="post" action="<?= e(BASE_URL) ?>/admin/employees/delete.php" onsubmit="return confirm('Xóa hồ sơ và tài khoản nhân viên này? Đơn hàng cũ vẫn được giữ.')"><?= csrfField() ?><input type="hidden" name="ma_nv" value="<?= e($employee['ma_nv']) ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button></form></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
