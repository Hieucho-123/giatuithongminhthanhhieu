/** Tính tạm tiền từng dòng qua API và hỗ trợ thêm/xóa dịch vụ động. */
async function tinhGiaDonHang(maDichVu, khoiLuong, csrfToken = window.CSRF_TOKEN) {
    const body = new URLSearchParams({
        ma_dv: maDichVu,
        khoi_luong: khoiLuong,
        _csrf_token: csrfToken || window.CSRF_TOKEN || ''
    });
    const response = await fetch(`${window.BASE_URL || ''}/api/calc-price.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
        body
    });
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Không tính được giá dịch vụ.');
    return result;
}

document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('.order-items-form');
    const lines = document.getElementById('orderLines');
    const totalLabel = document.getElementById('orderTotal');
    if (!form || !lines || !totalLabel) return;

    const formatMoney = (amount) => `${new Intl.NumberFormat('vi-VN').format(Math.round(amount))} ₫`;
    const updateTotal = () => {
        const total = [...lines.querySelectorAll('[data-order-line]')]
            .reduce((sum, row) => sum + (Number(row.dataset.amount) || 0), 0);
        totalLabel.textContent = formatMoney(total);
    };

    // Hiện số tiền gần như tức thì từ giá trên biểu mẫu, sau đó đối chiếu qua API.
    const calculateLine = async (row) => {
        const service = row.querySelector('[data-service]');
        const weightField = row.querySelector('[data-weight]');
        const output = row.querySelector('[data-line-total]');
        const serviceId = service?.value || '';
        const weightText = weightField?.value || '';
        const weight = Number(weightText);
        const sequence = Number(row.dataset.calcSequence || 0) + 1;
        row.dataset.calcSequence = String(sequence);

        if (!serviceId || !Number.isFinite(weight) || weight <= 0) {
            row.dataset.amount = '0';
            if (output) output.textContent = '—';
            updateTotal();
            return;
        }

        const option = service.options[service.selectedIndex];
        const localPrice = Number(option?.dataset.price || 0);
        if (localPrice > 0) {
            row.dataset.amount = String(Math.round(weight * localPrice * 100) / 100);
            if (output) output.textContent = formatMoney(Number(row.dataset.amount));
            updateTotal();
        }

        try {
            const result = await tinhGiaDonHang(serviceId, weightText);
            if (Number(row.dataset.calcSequence) !== sequence) return;
            row.dataset.amount = String(Number(result.thanh_tien) || 0);
            if (output) output.textContent = result.hien_thi;
        } catch (error) {
            if (Number(row.dataset.calcSequence) !== sequence) return;
            row.dataset.amount = '0';
            if (output) {
                output.textContent = 'Chưa tính được';
                output.title = error.message;
            }
        }
        updateTotal();
    };

    const scheduleCalculation = (row) => {
        window.clearTimeout(row._calcTimer);
        row._calcTimer = window.setTimeout(() => calculateLine(row), 180);
    };

    form.addEventListener('change', (event) => {
        if (event.target.matches('[data-service]')) scheduleCalculation(event.target.closest('[data-order-line]'));
        if (event.target.id === 'ma_kh') toggleQuickCustomer();
    });
    form.addEventListener('input', (event) => {
        if (event.target.matches('[data-weight]')) scheduleCalculation(event.target.closest('[data-order-line]'));
    });
    form.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-line]');
        if (!removeButton) return;
        const row = removeButton.closest('[data-order-line]');
        if (lines.querySelectorAll('[data-order-line]').length <= 1) {
            row.querySelector('[data-service]').value = '';
            row.querySelector('[data-weight]').value = '';
            row.dataset.amount = '0';
            row.querySelector('[data-line-total]').textContent = '—';
        } else {
            row.remove();
        }
        updateTotal();
    });

    document.getElementById('addOrderLine')?.addEventListener('click', () => {
        const template = document.getElementById('orderLineTemplate');
        if (!template || lines.querySelectorAll('[data-order-line]').length >= 30) return;
        lines.appendChild(template.content.cloneNode(true));
    });

    const toggleQuickCustomer = () => {
        const selector = document.getElementById('ma_kh');
        const fields = document.getElementById('newCustomerFields');
        if (!selector || !fields) return;
        const isNew = selector.value === '__new__';
        fields.classList.toggle('d-none', !isNew);
        fields.querySelectorAll('input').forEach((input) => {
            input.required = isNew && ['kh_moi_ho_ten', 'kh_moi_sdt'].includes(input.name);
        });
    };
    toggleQuickCustomer();

    const customerSearch = document.getElementById('customerSearch');
    const customerSelect = document.getElementById('ma_kh');
    customerSearch?.addEventListener('input', () => {
        const query = customerSearch.value.trim().toLocaleLowerCase('vi');
        [...customerSelect.options].forEach((option) => {
            if (option.value === '' || option.value === '__new__') {
                option.hidden = false;
                return;
            }
            option.hidden = query !== '' && !option.textContent.toLocaleLowerCase('vi').includes(query);
        });
    });

    // Khách hàng nhận gợi ý dịch vụ từ các đơn trước của chính mình.
    const suggestionBox = document.getElementById('serviceSuggestion');
    if (suggestionBox) {
        fetch(`${window.BASE_URL || ''}/api/suggest-service.php`, { headers: { Accept: 'application/json' }, cache: 'no-store' })
            .then(async (response) => {
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Không tải được gợi ý.');
                return result.data || [];
            })
            .then((suggestions) => {
                const best = suggestions[0];
                if (!best) return;
                const label = document.getElementById('serviceSuggestionText');
                const selectButton = document.getElementById('applyServiceSuggestion');
                label.textContent = `Bạn thường dùng: ${best.ten_dv} · ${new Intl.NumberFormat('vi-VN').format(Number(best.don_gia) || 0)} ₫/${best.don_vi_tinh} (đã chọn ${best.so_lan_chon} lần).`;
                suggestionBox.classList.remove('d-none');
                selectButton?.addEventListener('click', () => {
                    let targetRow = [...lines.querySelectorAll('[data-order-line]')]
                        .find((row) => !row.querySelector('[data-service]')?.value);
                    if (!targetRow && lines.querySelectorAll('[data-order-line]').length < 30) {
                        const template = document.getElementById('orderLineTemplate');
                        lines.appendChild(template.content.cloneNode(true));
                        targetRow = lines.lastElementChild;
                    }
                    const serviceSelect = targetRow?.querySelector('[data-service]');
                    if (!serviceSelect) return;
                    serviceSelect.value = String(best.ma_dv);
                    serviceSelect.dispatchEvent(new Event('change', { bubbles: true }));
                    targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
                });
            })
            .catch(() => { suggestionBox.classList.add('d-none'); });
    }

    lines.querySelectorAll('[data-order-line]').forEach((row) => {
        if (row.querySelector('[data-service]')?.value && row.querySelector('[data-weight]')?.value) scheduleCalculation(row);
    });
    updateTotal();
});
