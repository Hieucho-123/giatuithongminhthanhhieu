<?php
/** Gợi ý các dịch vụ đang hoạt động, ưu tiên dịch vụ được chọn nhiều. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
requireApiRole('admin', 'nhanvien', 'khachhang');
$stmt = getPDO()->prepare('SELECT dv.ma_dv, dv.ten_dv, dv.don_gia, dv.don_vi_tinh, COUNT(ct.ma_ctdh) AS so_lan_chon FROM DICH_VU dv LEFT JOIN CHI_TIET_DON_HANG ct ON ct.ma_dv = dv.ma_dv WHERE dv.trang_thai = 1 GROUP BY dv.ma_dv, dv.ten_dv, dv.don_gia, dv.don_vi_tinh ORDER BY so_lan_chon DESC, dv.ma_dv LIMIT 5');
$stmt->execute();
echo json_encode(['success' => true, 'data' => $stmt->fetchAll()], JSON_UNESCAPED_UNICODE);
