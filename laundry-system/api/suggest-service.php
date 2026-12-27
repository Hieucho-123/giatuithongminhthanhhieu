<?php
/** Gợi ý dịch vụ theo lịch sử riêng của khách hoặc mức dùng chung của tiệm. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
requireApiRole('admin', 'nhanvien', 'khachhang');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Phương thức yêu cầu không được hỗ trợ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = getPDO();
    if (currentUser()['role'] === 'khachhang') {
        $customerId = (int)(currentUser()['customer_id'] ?? 0);
        if ($customerId < 1) {
            echo json_encode(['success' => true, 'data' => []], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $stmt = $pdo->prepare(
            'SELECT dv.ma_dv, dv.ten_dv, dv.don_gia, dv.don_vi_tinh, COUNT(ct.ma_ctdh) AS so_lan_chon
             FROM DICH_VU dv JOIN CHI_TIET_DON_HANG ct ON ct.ma_dv = dv.ma_dv
             JOIN DON_HANG dh ON dh.ma_dh = ct.ma_dh
             WHERE dv.trang_thai = 1 AND dh.ma_kh = :customer_id
             GROUP BY dv.ma_dv, dv.ten_dv, dv.don_gia, dv.don_vi_tinh
             ORDER BY so_lan_chon DESC, dv.ma_dv LIMIT 5'
        );
        $stmt->execute(['customer_id' => $customerId]);
    } else {
        $stmt = $pdo->query(
            'SELECT dv.ma_dv, dv.ten_dv, dv.don_gia, dv.don_vi_tinh, COUNT(ct.ma_ctdh) AS so_lan_chon
             FROM DICH_VU dv LEFT JOIN CHI_TIET_DON_HANG ct ON ct.ma_dv = dv.ma_dv
             WHERE dv.trang_thai = 1
             GROUP BY dv.ma_dv, dv.ten_dv, dv.don_gia, dv.don_vi_tinh
             ORDER BY so_lan_chon DESC, dv.ma_dv LIMIT 5'
        );
    }
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Không thể tải gợi ý dịch vụ.'], JSON_UNESCAPED_UNICODE);
}
