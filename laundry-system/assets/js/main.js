/** Tương tác chung: menu điện thoại, biểu mẫu và cảnh báo đơn quá hạn. */
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggle = document.getElementById('sidebarToggle');
    const closeMenu = () => {
        sidebar?.classList.remove('is-open');
        backdrop?.classList.remove('is-visible');
    };
    toggle?.addEventListener('click', () => {
        sidebar?.classList.toggle('is-open');
        backdrop?.classList.toggle('is-visible');
    });
    backdrop?.addEventListener('click', closeMenu);

    document.querySelectorAll('.needs-validation').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // Làm mới thông báo đơn quá hạn ngay khi mở trang và mỗi phút một lần.
    const lateBadge = document.getElementById('lateOrderCount');
    const lateList = document.getElementById('lateOrderList');
    const formatOrderCode = (id) => `DH${String(id).padStart(5, '0')}`;
    const renderLateOrders = (orders) => {
        if (!lateList || !lateBadge) return;
        lateBadge.textContent = String(orders.length);
        lateBadge.classList.toggle('d-none', orders.length === 0);
        lateList.replaceChildren();
        if (orders.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'small text-secondary px-2 py-2';
            empty.textContent = 'Hiện không có đơn quá hạn.';
            lateList.appendChild(empty);
            return;
        }
        orders.slice(0, 8).forEach((order) => {
            const link = document.createElement('a');
            link.className = 'dropdown-item late-order-item';
            link.href = `${window.BASE_URL || ''}/admin/orders/detail.php?id=${encodeURIComponent(order.ma_dh)}`;
            const code = document.createElement('strong');
            code.textContent = formatOrderCode(order.ma_dh);
            const customer = document.createElement('span');
            customer.textContent = ` · ${order.ho_ten || 'Khách hàng'}`;
            const details = document.createElement('small');
            details.textContent = `${order.ten_trang_thai || ''} · hẹn ${order.ngay_hen_tra || ''}`;
            link.append(code, customer, details);
            lateList.appendChild(link);
        });
    };
    const refreshLateOrders = async () => {
        if (!lateList) return;
        try {
            const response = await fetch(`${window.BASE_URL || ''}/api/check-late-orders.php`, {
                headers: { Accept: 'application/json' }, cache: 'no-store'
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Không tải được cảnh báo.');
            renderLateOrders(Array.isArray(result.data) ? result.data : []);
        } catch (error) {
            lateList.textContent = 'Không thể tải cảnh báo quá hạn.';
        }
    };
    if (lateList) {
        refreshLateOrders();
        window.setInterval(refreshLateOrders, 60000);
    }

    // Trang theo dõi tự tải lại để nhận trạng thái mới nhất từ tiệm.
    const autoRefresh = document.querySelector('[data-auto-refresh-seconds]');
    const refreshSeconds = Number(autoRefresh?.dataset.autoRefreshSeconds || 0);
    if (refreshSeconds >= 10 && refreshSeconds <= 3600) {
        window.setTimeout(() => window.location.reload(), refreshSeconds * 1000);
    }
});
