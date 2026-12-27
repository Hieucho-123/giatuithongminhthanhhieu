/** Lọc nhanh các khách hàng đang hiển thị trên trang hiện tại. */
document.addEventListener('DOMContentLoaded', () => {
    const search = document.querySelector('[data-customer-search]');
    const rows = [...document.querySelectorAll('[data-customer-row]')];
    const emptyMessage = document.querySelector('[data-customer-filter-empty]');
    if (!search || rows.length === 0) return;

    search.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase('vi');
        let visibleCount = 0;
        rows.forEach((row) => {
            const matches = row.textContent.toLocaleLowerCase('vi').includes(query);
            row.hidden = !matches;
            if (matches) visibleCount += 1;
        });
        if (emptyMessage) emptyMessage.hidden = visibleCount !== 0;
    });
});
