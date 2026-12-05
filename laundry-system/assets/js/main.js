/** Tương tác chung: mở menu điện thoại và kiểm tra biểu mẫu Bootstrap. */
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
});
