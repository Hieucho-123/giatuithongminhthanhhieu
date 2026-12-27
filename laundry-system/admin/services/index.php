<?php
/** Danh sách dịch vụ; nhân viên chỉ được xem, admin được quản lý. */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin', 'nhanvien');
$search = trim((string)($_GET['q'] ?? ''));
$like = '%' . $search . '%';
$stmt = getPDO()->prepare('SELECT ma_dv, ten_dv, mo_ta, don_gia, don_vi_tinh, trang_thai FROM DICH_VU WHERE ten_dv LIKE :name OR mo_ta LIKE :description ORDER BY trang_thai DESC, ma_dv DESC');
$stmt->execute(['name' => $like, 'description' => $like]);
$services = $stmt->fetchAll();
$isAdmin = currentUser()['role'] === 'admin';
$pageTitle = 'Quản lý dịch vụ';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3"><div><h1 class="h4 mb-1">Dịch vụ</h1><div class="text-secondary small">Nhân viên có quyền xem; chỉ quản trị viên được thay đổi giá và trạng thái.</div></div><?php if ($isAdmin): ?><a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/services/add.php"><i class="bi bi-plus-circle me-2"></i>Thêm dịch vụ</a><?php endif; ?></div>
<form class="row g-2 mb-3" method="get"><div class="col-sm-8 col-md-5"><input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Tìm tên hoặc mô tả dịch vụ"></div><div class="col-auto"><button class="btn btn-outline-primary">Tìm kiếm</button><a class="btn btn-light" href="<?= e(BASE_URL) ?>/admin/services/index.php">Xóa lọc</a></div></form>
<div class="table-responsive"><table class="table table-hover"><thead><tr><th>Mã</th><th>Dịch vụ</th><th>Đơn giá</th><th>Đơn vị</th><th>Trạng thái</th><?php if ($isAdmin): ?><th class="text-end">Thao tác</th><?php endif; ?></tr></thead><tbody>
<?php if (!$services): ?><tr><td colspan="<?= $isAdmin ? 6 : 5 ?>" class="text-center text-secondary py-4">Chưa có dịch vụ phù hợp.</td></tr><?php endif; ?>
<?php foreach ($services as $service): ?><tr><td>DV<?= e(str_pad((string)$service['ma_dv'], 4, '0', STR_PAD_LEFT)) ?></td><td><div class="fw-semibold"><?= e($service['ten_dv']) ?></div><small class="text-secondary"><?= e($service['mo_ta'] ?: '—') ?></small></td><td><?= e(formatMoney($service['don_gia'])) ?></td><td><?= e($service['don_vi_tinh']) ?></td><td><span class="badge <?= (int)$service['trang_thai'] === 1 ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= (int)$service['trang_thai'] === 1 ? 'Đang cung cấp' : 'Đang ẩn' ?></span></td>
<?php if ($isAdmin): ?><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/admin/services/edit.php?id=<?= e($service['ma_dv']) ?>">Sửa</a><form class="d-inline" method="post" action="<?= e(BASE_URL) ?>/admin/services/delete.php" onsubmit="return confirm('<?= (int)$service['trang_thai'] === 1 ? 'Ngừng cung cấp' : 'Mở lại' ?> dịch vụ này?')"><?= csrfField() ?><input type="hidden" name="ma_dv" value="<?= e($service['ma_dv']) ?>"><button class="btn btn-sm <?= (int)$service['trang_thai'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>" type="submit"><?= (int)$service['trang_thai'] === 1 ? 'Ngừng dùng' : 'Mở lại' ?></button></form></td><?php endif; ?>
</tr><?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
