<?php
/** Dữ liệu tổng quan trả về dạng JSON cho biểu đồ. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
requireApiRole('admin', 'nhanvien');
$stmt = getPDO()->prepare('SELECT tt.ten_trang_thai, COUNT(dh.ma_dh) AS so_don FROM TRANG_THAI tt LEFT JOIN DON_HANG dh ON dh.ma_tt = tt.ma_tt GROUP BY tt.ma_tt, tt.ten_trang_thai ORDER BY tt.thu_tu');
$stmt->execute();
echo json_encode(['success' => true, 'data' => $stmt->fetchAll()], JSON_UNESCAPED_UNICODE);
