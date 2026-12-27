<?php
/** Menu thay đổi tùy vai trò đang đăng nhập. */
$role = (string)($user['role'] ?? '');
$adminMenu = [
    ['Tổng quan', 'admin/dashboard.php', 'bi-speedometer2'],
    ['Khách hàng', 'admin/customers/index.php', 'bi-people'],
    ['Thêm khách hàng', 'admin/customers/add.php', 'bi-person-plus'],
    ['Đơn hàng', 'admin/orders/index.php', 'bi-bag'],
    ['Tạo đơn hàng', 'admin/orders/create.php', 'bi-plus-square'],
    ['Dịch vụ', 'admin/services/index.php', 'bi-tags'],
    ['Thanh toán', 'admin/payments/index.php', 'bi-credit-card'],
    ['Nhân viên', 'admin/employees/index.php', 'bi-person-badge'],
    ['Tài khoản', 'admin/accounts/index.php', 'bi-person-gear'],
    ['Báo cáo', 'admin/reports/index.php', 'bi-bar-chart'],
    ['Cài đặt', 'admin/settings/index.php', 'bi-gear'],
];
$staffMenu = [
    ['Tổng quan', 'admin/dashboard.php', 'bi-speedometer2'],
    ['Khách hàng', 'admin/customers/index.php', 'bi-people'],
    ['Đơn hàng', 'admin/orders/index.php', 'bi-bag'],
    ['Thanh toán', 'admin/payments/index.php', 'bi-credit-card'],
];
$customerMenu = [
    ['Tổng quan', 'customer/dashboard.php', 'bi-house'],
    ['Đặt đơn', 'customer/create-order.php', 'bi-plus-square'],
    ['Đơn của tôi', 'customer/my-orders.php', 'bi-bag-check'],
    ['Thông báo', 'customer/notifications.php', 'bi-bell'],
];
$menu = $role === 'admin' ? $adminMenu : ($role === 'nhanvien' ? $staffMenu : $customerMenu);
$currentPath = str_replace('\\', '/', (string)($_SERVER['PHP_SELF'] ?? ''));
?>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<aside class="sidebar" id="appSidebar">
    <a class="brand" href="<?= e(BASE_URL) ?>/index.php">
        <img src="<?= e(BASE_URL) ?>/assets/images/logo.svg" alt="Logo giọt nước của tiệm">
        <span>Giặt Ủi<br><small>Thông minh</small></span>
    </a>
    <nav class="sidebar-menu" aria-label="Điều hướng chính">
        <div class="menu-caption">MENU CHÍNH</div>
        <?php foreach ($menu as [$label, $path, $icon]): ?>
            <a class="menu-link <?= str_ends_with($currentPath, $path) ? 'active' : '' ?>" href="<?= e(BASE_URL . '/' . $path) ?>">
                <i class="bi <?= e($icon) ?>"></i><span><?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <form class="sidebar-logout" action="<?= e(BASE_URL) ?>/auth/logout.php" method="post">
        <?= csrfField() ?>
        <button class="menu-link logout-link" type="submit"><i class="bi bi-box-arrow-left"></i><span>Đăng xuất</span></button>
    </form>
</aside>
