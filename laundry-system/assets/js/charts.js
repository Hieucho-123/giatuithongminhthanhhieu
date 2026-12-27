/** Tải dữ liệu biểu đồ từ API và vẽ biểu đồ dashboard/báo cáo. */
document.addEventListener('DOMContentLoaded', async () => {
    if (typeof Chart === 'undefined') return;
    const palette = ['#1F4E9C', '#6b52aa', '#1395a5', '#e39a2d', '#c75a83', '#2b9b68', '#758398'];
    const money = (value) => `${new Intl.NumberFormat('vi-VN').format(Math.round(value || 0))} ₫`;

    const revenueCanvas = document.getElementById('revenueChart');
    const statusCanvas = document.getElementById('statusChart');
    if (revenueCanvas || statusCanvas) {
        try {
            const response = await fetch(`${window.BASE_URL || ''}/api/stats.php`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Không tải được số liệu.');
            if (revenueCanvas) {
                new Chart(revenueCanvas, {
                    type: 'bar',
                    data: {
                        labels: result.doanh_thu_7_ngay.map((item) => item.nhan),
                        datasets: [{ label: 'Doanh thu', data: result.doanh_thu_7_ngay.map((item) => Number(item.doanh_thu)), backgroundColor: '#1F4E9C', borderRadius: 7, maxBarThickness: 44 }]
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        plugins: { legend: { display: false }, tooltip: { callbacks: { label: (item) => money(item.raw) } } },
                        scales: { y: { beginAtZero: true, ticks: { callback: (value) => money(value) } }, x: { grid: { display: false } } }
                    }
                });
            }
            if (statusCanvas) {
                new Chart(statusCanvas, {
                    type: 'pie',
                    data: {
                        labels: result.don_theo_trang_thai.map((item) => item.ten_trang_thai),
                        datasets: [{ data: result.don_theo_trang_thai.map((item) => Number(item.so_don)), backgroundColor: palette, borderWidth: 2, borderColor: '#fff' }]
                    },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14 } } } }
                });
            }
        } catch (error) {
            document.querySelectorAll('.chart-error').forEach((element) => { element.textContent = 'Không tải được biểu đồ. Hãy tải lại trang.'; });
        }
    }

    const reportCanvas = document.getElementById('reportRevenueChart');
    if (reportCanvas && window.REPORT_CHART_DATA) {
        const report = window.REPORT_CHART_DATA;
        new Chart(reportCanvas, {
            type: 'bar',
            data: { labels: report.labels, datasets: [{ label: 'Doanh thu', data: report.values, backgroundColor: '#1F4E9C', borderRadius: 6, maxBarThickness: 38 }] },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: (item) => money(item.raw) } } },
                scales: { y: { beginAtZero: true, ticks: { callback: (value) => money(value) } }, x: { grid: { display: false } } }
            }
        });
    }
});
