/** Hàm gửi yêu cầu tính giá sang API; trang dùng cần gắn CSRF token. */
async function tinhGiaDonHang(maDichVu, khoiLuong, csrfToken = window.CSRF_TOKEN) {
    const body = new URLSearchParams({ ma_dv: maDichVu, khoi_luong: khoiLuong, _csrf_token: csrfToken || window.CSRF_TOKEN || '' });
    const response = await fetch(`${window.BASE_URL || ''}/api/calc-price.php`, {
        method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' }, body
    });
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Không tính được giá.');
    return result;
}
