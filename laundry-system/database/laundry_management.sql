-- CSDL mẫu hệ thống quản lý tiệm giặt ủi.
-- XAMPP: chạy nguyên file. InfinityFree: chọn CSDL trong phpMyAdmin trước,
-- sau đó bỏ/sửa hai lệnh CREATE DATABASE và USE theo tên CSDL được cấp.
CREATE DATABASE IF NOT EXISTS laundry_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE laundry_management;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS KHACH_HANG (
    ma_kh INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ho_ten VARCHAR(120) NOT NULL,
    so_dien_thoai VARCHAR(20) NOT NULL,
    dia_chi VARCHAR(255) NOT NULL DEFAULT '',
    email VARCHAR(150) NULL,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_khach_hang_sdt (so_dien_thoai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS NHAN_VIEN (
    ma_nv INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ho_ten VARCHAR(120) NOT NULL,
    so_dien_thoai VARCHAR(20) NOT NULL,
    chuc_vu VARCHAR(80) NOT NULL,
    trang_thai TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1: đang làm, 0: ngừng làm',
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS TAI_KHOAN (
    ma_tk INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten_dang_nhap VARCHAR(50) NOT NULL UNIQUE,
    mat_khau VARCHAR(255) NOT NULL COMMENT 'Chuỗi băm bcrypt từ password_hash()',
    vai_tro ENUM('admin','nhanvien','khachhang') NOT NULL,
    ma_kh INT UNSIGNED NULL,
    ma_nv INT UNSIGNED NULL,
    trang_thai TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1: hoạt động, 0: bị khóa',
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tai_khoan_khach (ma_kh),
    UNIQUE KEY uq_tai_khoan_nhan_vien (ma_nv),
    CONSTRAINT fk_tai_khoan_khach_hang FOREIGN KEY (ma_kh) REFERENCES KHACH_HANG(ma_kh) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_tai_khoan_nhan_vien FOREIGN KEY (ma_nv) REFERENCES NHAN_VIEN(ma_nv) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS DICH_VU (
    ma_dv INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten_dv VARCHAR(120) NOT NULL,
    mo_ta TEXT NULL,
    don_gia DECIMAL(12,2) NOT NULL DEFAULT 0,
    don_vi_tinh VARCHAR(30) NOT NULL DEFAULT 'kg',
    trang_thai TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1: đang cung cấp, 0: tạm ẩn',
    INDEX idx_dich_vu_trang_thai (trang_thai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS TRANG_THAI (
    ma_tt TINYINT UNSIGNED PRIMARY KEY,
    ten_trang_thai VARCHAR(50) NOT NULL UNIQUE,
    thu_tu TINYINT UNSIGNED NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS DON_HANG (
    ma_dh INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_kh INT UNSIGNED NOT NULL,
    ma_nv INT UNSIGNED NULL,
    ma_tt TINYINT UNSIGNED NOT NULL,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_hen_tra DATETIME NOT NULL,
    tong_tien DECIMAL(12,2) NOT NULL DEFAULT 0,
    ghi_chu TEXT NULL,
    INDEX idx_don_hang_ngay_hen (ngay_hen_tra),
    INDEX idx_don_hang_trang_thai (ma_tt),
    INDEX idx_don_hang_khach (ma_kh),
    CONSTRAINT fk_don_hang_khach_hang FOREIGN KEY (ma_kh) REFERENCES KHACH_HANG(ma_kh) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_don_hang_nhan_vien FOREIGN KEY (ma_nv) REFERENCES NHAN_VIEN(ma_nv) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_don_hang_trang_thai FOREIGN KEY (ma_tt) REFERENCES TRANG_THAI(ma_tt) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS LICH_SU_TRANG_THAI (
    ma_ls INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_dh INT UNSIGNED NOT NULL,
    ma_tt TINYINT UNSIGNED NOT NULL,
    ma_tk INT UNSIGNED NULL,
    ghi_chu VARCHAR(255) NOT NULL DEFAULT '',
    ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_lich_su_don_trang_thai (ma_dh, ma_tt),
    INDEX idx_lich_su_don_cap_nhat (ma_dh, ngay_cap_nhat),
    CONSTRAINT fk_lich_su_don FOREIGN KEY (ma_dh) REFERENCES DON_HANG(ma_dh) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_lich_su_trang_thai FOREIGN KEY (ma_tt) REFERENCES TRANG_THAI(ma_tt) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_lich_su_tai_khoan FOREIGN KEY (ma_tk) REFERENCES TAI_KHOAN(ma_tk) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS THONG_BAO (
    ma_tb INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_kh INT UNSIGNED NOT NULL,
    ma_dh INT UNSIGNED NOT NULL,
    tieu_de VARCHAR(120) NOT NULL,
    noi_dung VARCHAR(255) NOT NULL,
    da_doc TINYINT(1) NOT NULL DEFAULT 0,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_thong_bao_don_hang (ma_dh),
    INDEX idx_thong_bao_khach_doc_ngay (ma_kh, da_doc, ngay_tao),
    CONSTRAINT fk_thong_bao_khach FOREIGN KEY (ma_kh) REFERENCES KHACH_HANG(ma_kh) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_thong_bao_don FOREIGN KEY (ma_dh) REFERENCES DON_HANG(ma_dh) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS CHI_TIET_DON_HANG (
    ma_ctdh INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_dh INT UNSIGNED NOT NULL,
    ma_dv INT UNSIGNED NOT NULL,
    loai_do VARCHAR(120) NOT NULL DEFAULT 'Quần áo',
    khoi_luong DECIMAL(5,2) NOT NULL,
    don_gia DECIMAL(12,2) NOT NULL,
    thanh_tien DECIMAL(12,2) NOT NULL,
    INDEX idx_chi_tiet_don (ma_dh),
    CONSTRAINT fk_chi_tiet_don_hang FOREIGN KEY (ma_dh) REFERENCES DON_HANG(ma_dh) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_chi_tiet_dich_vu FOREIGN KEY (ma_dv) REFERENCES DICH_VU(ma_dv) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS THANH_TOAN (
    ma_thanh_toan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_dh INT UNSIGNED NOT NULL,
    phuong_thuc VARCHAR(40) NOT NULL DEFAULT 'tien_mat',
    so_tien DECIMAL(12,2) NOT NULL,
    trang_thai ENUM('chua_thanh_toan','da_thanh_toan','hoan_tien') NOT NULL DEFAULT 'chua_thanh_toan',
    ngay_thanh_toan DATETIME NULL,
    UNIQUE KEY uq_thanh_toan_don_hang (ma_dh),
    INDEX idx_thanh_toan_ngay (ngay_thanh_toan),
    CONSTRAINT fk_thanh_toan_don_hang FOREIGN KEY (ma_dh) REFERENCES DON_HANG(ma_dh) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảy trạng thái theo đúng thứ tự xử lý.
INSERT INTO TRANG_THAI (ma_tt, ten_trang_thai, thu_tu) VALUES
(1,'Đã tiếp nhận',1),(2,'Đang phân loại',2),(3,'Đang giặt',3),(4,'Đang sấy',4),
(5,'Đang ủi',5),(6,'Đã hoàn thành',6),(7,'Đã giao',7)
ON DUPLICATE KEY UPDATE ten_trang_thai=VALUES(ten_trang_thai), thu_tu=VALUES(thu_tu);

INSERT INTO DICH_VU (ma_dv,ten_dv,mo_ta,don_gia,don_vi_tinh,trang_thai) VALUES
(1,'Giặt thường','Giặt quần áo hằng ngày, phù hợp nhiều loại vải.',25000,'kg',1),
(2,'Giặt nhanh','Giặt và xử lý nhanh cho nhu cầu lấy sớm.',35000,'kg',1),
(3,'Giặt hấp','Làm sạch nhẹ nhàng cho trang phục cần chăm sóc riêng.',60000,'kg',1),
(4,'Sấy','Sấy khô quần áo sau khi giặt.',18000,'kg',1),
(5,'Ủi','Ủi phẳng quần áo đã giặt sạch.',20000,'kg',1),
(6,'Giặt + sấy','Gói giặt và sấy tiện lợi.',40000,'kg',1)
ON DUPLICATE KEY UPDATE ten_dv=VALUES(ten_dv), mo_ta=VALUES(mo_ta), don_gia=VALUES(don_gia), don_vi_tinh=VALUES(don_vi_tinh), trang_thai=VALUES(trang_thai);

INSERT INTO NHAN_VIEN (ma_nv,ho_ten,so_dien_thoai,chuc_vu,trang_thai) VALUES
(1,'Nguyễn Minh An','0901000001','Nhân viên tiếp nhận',1),
(2,'Trần Thu Hà','0901000002','Nhân viên giặt ủi',1),
(3,'Lê Quốc Bảo','0901000003','Nhân viên giao nhận',1)
ON DUPLICATE KEY UPDATE ho_ten=VALUES(ho_ten), so_dien_thoai=VALUES(so_dien_thoai), chuc_vu=VALUES(chuc_vu), trang_thai=VALUES(trang_thai);

INSERT INTO KHACH_HANG (ma_kh,ho_ten,so_dien_thoai,dia_chi,email) VALUES
(1,'Phạm Ngọc Mai','0912000001','12 Nguyễn Trãi, Quận 1, TP. Hồ Chí Minh','mai@example.com'),
(2,'Trần Văn Nam','0912000002','25 Lê Lợi, Quận 3, TP. Hồ Chí Minh','nam@example.com'),
(3,'Lê Thu Trang','0912000003','8 Phan Xích Long, Phú Nhuận, TP. Hồ Chí Minh','trang@example.com'),
(4,'Nguyễn Hoàng Long','0912000004','45 Võ Văn Tần, Quận 3, TP. Hồ Chí Minh','long@example.com'),
(5,'Đỗ Minh Châu','0912000005','3 Nguyễn Văn Cừ, Quận 5, TP. Hồ Chí Minh','chau@example.com'),
(6,'Võ Gia Huy','0912000006','19 Điện Biên Phủ, Bình Thạnh, TP. Hồ Chí Minh','huy@example.com'),
(7,'Bùi Thảo Vy','0912000007','6 Trường Sa, Phú Nhuận, TP. Hồ Chí Minh','vy@example.com'),
(8,'Phan Đức Thịnh','0912000008','31 Cách Mạng Tháng Tám, Quận 10, TP. Hồ Chí Minh','thinh@example.com'),
(9,'Hoàng Yến Nhi','0912000009','22 Nguyễn Oanh, Gò Vấp, TP. Hồ Chí Minh','nhi@example.com'),
(10,'Đặng Tuấn Kiệt','0912000010','17 Tô Hiến Thành, Quận 10, TP. Hồ Chí Minh','kiet@example.com')
ON DUPLICATE KEY UPDATE ho_ten=VALUES(ho_ten), so_dien_thoai=VALUES(so_dien_thoai), dia_chi=VALUES(dia_chi), email=VALUES(email);

-- Hash bcrypt riêng, đã tạo cho từng mật khẩu mẫu.
INSERT INTO TAI_KHOAN (ma_tk,ten_dang_nhap,mat_khau,vai_tro,ma_kh,ma_nv,trang_thai) VALUES
(1,'admin','$2y$10$URA.OVGEiCp6r01Y2qljG.ZFG9rAC1AIA0iAFJ/R1AZWWGky7DqBy','admin',NULL,NULL,1),
(2,'nhanvien1','$2y$10$/R.eiEaT.P65a5SmVpR5e.nbL1AceX7yOVUGau.GBgQQJb8W5iGzm','nhanvien',NULL,1,1),
(3,'khachhang1','$2y$10$7dbHLJRhsOATyZA7l1qxA.vLQ.MooNtf.Ly7yE5n84mSH/SN8zPfO','khachhang',1,NULL,1)
ON DUPLICATE KEY UPDATE ten_dang_nhap=VALUES(ten_dang_nhap), mat_khau=VALUES(mat_khau), vai_tro=VALUES(vai_tro), ma_kh=VALUES(ma_kh), ma_nv=VALUES(ma_nv), trang_thai=VALUES(trang_thai);

-- 20 đơn ở nhiều công đoạn; các đơn 4, 5, 6, 7, 11, 12, 13, 14 đã quá hẹn.
INSERT INTO DON_HANG (ma_dh,ma_kh,ma_nv,ma_tt,ngay_tao,ngay_hen_tra,tong_tien,ghi_chu) VALUES
(1,1,1,7,DATE_SUB(NOW(),INTERVAL 10 DAY),DATE_SUB(NOW(),INTERVAL 8 DAY),160000,'Đã giao khách.'),
(2,2,2,7,DATE_SUB(NOW(),INTERVAL 9 DAY),DATE_SUB(NOW(),INTERVAL 6 DAY),125000,'Đã giao khách.'),
(3,3,2,6,DATE_SUB(NOW(),INTERVAL 7 DAY),DATE_SUB(NOW(),INTERVAL 4 DAY),180000,'Chờ khách đến nhận.'),
(4,4,2,5,DATE_SUB(NOW(),INTERVAL 6 DAY),DATE_SUB(NOW(),INTERVAL 3 DAY),120000,'Áo sơ mi cần ủi kỹ.'),
(5,5,1,4,DATE_SUB(NOW(),INTERVAL 5 DAY),DATE_SUB(NOW(),INTERVAL 2 DAY),95940,'Đơn mẫu quá hẹn.'),
(6,6,2,3,DATE_SUB(NOW(),INTERVAL 4 DAY),DATE_SUB(NOW(),INTERVAL 1 DAY),140000,'Đơn mẫu quá hẹn.'),
(7,7,1,2,DATE_SUB(NOW(),INTERVAL 3 DAY),DATE_SUB(NOW(),INTERVAL 1 DAY),75000,'Đơn mẫu quá hẹn.'),
(8,8,2,1,DATE_SUB(NOW(),INTERVAL 2 DAY),DATE_ADD(NOW(),INTERVAL 2 DAY),200000,'Khách hẹn lấy buổi chiều.'),
(9,9,3,6,DATE_SUB(NOW(),INTERVAL 10 DAY),DATE_SUB(NOW(),INTERVAL 8 DAY),80000,'Chờ khách đến nhận.'),
(10,10,3,7,DATE_SUB(NOW(),INTERVAL 8 DAY),DATE_SUB(NOW(),INTERVAL 6 DAY),160000,'Đã giao khách.'),
(11,1,2,3,DATE_SUB(NOW(),INTERVAL 6 DAY),DATE_SUB(NOW(),INTERVAL 3 DAY),105000,'Đơn mẫu quá hẹn.'),
(12,2,2,4,DATE_SUB(NOW(),INTERVAL 5 DAY),DATE_SUB(NOW(),INTERVAL 2 DAY),120000,'Đơn mẫu quá hẹn.'),
(13,3,1,5,DATE_SUB(NOW(),INTERVAL 4 DAY),DATE_SUB(NOW(),INTERVAL 1 DAY),60000,'Đơn mẫu quá hẹn.'),
(14,4,1,2,DATE_SUB(NOW(),INTERVAL 3 DAY),DATE_SUB(NOW(),INTERVAL 1 DAY),140000,'Đơn mẫu quá hẹn.'),
(15,5,2,1,DATE_SUB(NOW(),INTERVAL 2 DAY),DATE_ADD(NOW(),INTERVAL 2 DAY),100000,'Đang chờ phân loại.'),
(16,6,3,7,DATE_SUB(NOW(),INTERVAL 9 DAY),DATE_SUB(NOW(),INTERVAL 7 DAY),80000,'Đã giao khách.'),
(17,7,2,6,DATE_SUB(NOW(),INTERVAL 7 DAY),DATE_SUB(NOW(),INTERVAL 4 DAY),200000,'Hoàn tất, chờ nhận.'),
(18,8,2,5,DATE_SUB(NOW(),INTERVAL 3 DAY),DATE_ADD(NOW(),INTERVAL 1 DAY),90000,'Có áo cần ủi.'),
(19,9,1,3,DATE_SUB(NOW(),INTERVAL 2 DAY),DATE_ADD(NOW(),INTERVAL 2 DAY),79920,'Đang giặt.'),
(20,10,1,1,NOW(),DATE_ADD(NOW(),INTERVAL 3 DAY),120050,'Đơn mới tiếp nhận.')
ON DUPLICATE KEY UPDATE ma_kh=VALUES(ma_kh), ma_nv=VALUES(ma_nv), ma_tt=VALUES(ma_tt), ngay_tao=VALUES(ngay_tao), ngay_hen_tra=VALUES(ngay_hen_tra), tong_tien=VALUES(tong_tien), ghi_chu=VALUES(ghi_chu);

-- Lịch sử trạng thái minh họa cho các đơn mẫu; mỗi đơn chỉ có một lần ở mỗi bước.
INSERT IGNORE INTO LICH_SU_TRANG_THAI (ma_dh,ma_tt,ma_tk,ghi_chu,ngay_cap_nhat)
SELECT dh.ma_dh, tt.ma_tt, NULL, 'Dữ liệu mẫu: cập nhật tiến độ đơn hàng.',
       DATE_ADD(dh.ngay_tao, INTERVAL (tt.ma_tt - 1) HOUR)
FROM DON_HANG dh
JOIN TRANG_THAI tt ON tt.ma_tt <= dh.ma_tt;

-- Thông báo mẫu cho các đơn đã hoàn thành.
INSERT IGNORE INTO THONG_BAO (ma_kh,ma_dh,tieu_de,noi_dung,da_doc,ngay_tao)
SELECT dh.ma_kh, dh.ma_dh, 'Đơn hàng đã hoàn thành',
       CONCAT('Đơn DH', LPAD(dh.ma_dh, 5, '0'), ' đã hoàn tất và sẵn sàng nhận tại tiệm.'),
       0, NOW()
FROM DON_HANG dh
WHERE dh.ma_tt = 6;

INSERT INTO CHI_TIET_DON_HANG (ma_ctdh,ma_dh,ma_dv,loai_do,khoi_luong,don_gia,thanh_tien) VALUES
(1,1,6,'Quần áo thường',4.00,40000,160000),(2,2,1,'Quần áo thường',5.00,25000,125000),
(3,3,3,'Áo khoác',3.00,60000,180000),(4,4,5,'Áo sơ mi',6.00,20000,120000),
(5,5,4,'Chăn mỏng',5.33,18000,95940),(6,6,2,'Quần áo thường',4.00,35000,140000),
(7,7,1,'Quần áo thường',3.00,25000,75000),(8,8,6,'Quần áo thường',5.00,40000,200000),
(9,9,5,'Áo sơ mi',4.00,20000,80000),(10,10,6,'Quần áo thường',4.00,40000,160000),
(11,11,2,'Quần áo thường',3.00,35000,105000),(12,12,5,'Áo sơ mi',6.00,20000,120000),
(13,13,3,'Váy',1.00,60000,60000),(14,14,2,'Quần áo thường',4.00,35000,140000),
(15,15,1,'Quần áo thường',4.00,25000,100000),(16,16,5,'Áo sơ mi',4.00,20000,80000),
(17,17,6,'Quần áo thường',5.00,40000,200000),(18,18,3,'Áo khoác',1.50,60000,90000),
(19,19,4,'Quần áo thường',4.44,18000,79920),(20,20,2,'Quần áo thường',3.43,35000,120050)
ON DUPLICATE KEY UPDATE ma_dh=VALUES(ma_dh), ma_dv=VALUES(ma_dv), loai_do=VALUES(loai_do), khoi_luong=VALUES(khoi_luong), don_gia=VALUES(don_gia), thanh_tien=VALUES(thanh_tien);

INSERT INTO THANH_TOAN (ma_thanh_toan,ma_dh,phuong_thuc,so_tien,trang_thai,ngay_thanh_toan) VALUES
(1,1,'tien_mat',160000,'da_thanh_toan',DATE_SUB(NOW(),INTERVAL 0 DAY)),
(2,2,'chuyen_khoan',125000,'da_thanh_toan',DATE_SUB(NOW(),INTERVAL 1 DAY)),
(3,3,'tien_mat',180000,'da_thanh_toan',DATE_SUB(NOW(),INTERVAL 2 DAY)),
(4,4,'tien_mat',120000,'chua_thanh_toan',NULL),
(5,5,'tien_mat',95940,'chua_thanh_toan',NULL),
(6,6,'tien_mat',140000,'chua_thanh_toan',NULL),
(7,7,'tien_mat',75000,'chua_thanh_toan',NULL),
(8,8,'tien_mat',200000,'chua_thanh_toan',NULL),
(9,9,'tien_mat',80000,'da_thanh_toan',DATE_SUB(NOW(),INTERVAL 3 DAY)),
(10,10,'chuyen_khoan',160000,'da_thanh_toan',DATE_SUB(NOW(),INTERVAL 4 DAY)),
(11,11,'tien_mat',105000,'chua_thanh_toan',NULL),
(12,12,'tien_mat',120000,'chua_thanh_toan',NULL),
(13,13,'tien_mat',60000,'chua_thanh_toan',NULL),
(14,14,'tien_mat',140000,'chua_thanh_toan',NULL),
(15,15,'tien_mat',100000,'chua_thanh_toan',NULL),
(16,16,'tien_mat',80000,'da_thanh_toan',DATE_SUB(NOW(),INTERVAL 5 DAY)),
(17,17,'tien_mat',200000,'da_thanh_toan',DATE_SUB(NOW(),INTERVAL 6 DAY)),
(18,18,'tien_mat',90000,'chua_thanh_toan',NULL),
(19,19,'tien_mat',79920,'chua_thanh_toan',NULL),
(20,20,'tien_mat',120050,'chua_thanh_toan',NULL)
ON DUPLICATE KEY UPDATE ma_dh=VALUES(ma_dh), phuong_thuc=VALUES(phuong_thuc), so_tien=VALUES(so_tien), trang_thai=VALUES(trang_thai), ngay_thanh_toan=VALUES(ngay_thanh_toan);
