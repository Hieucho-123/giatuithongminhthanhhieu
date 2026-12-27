# Thiết kế cơ sở dữ liệu

Sơ đồ dưới đây mô tả 10 bảng trong database/laundry_management.sql. Bảng TAI_KHOAN liên kết tùy chọn với hồ sơ khách hàng hoặc nhân viên; tài khoản quản trị viên không cần hồ sơ riêng.

~~~mermaid
erDiagram
    KHACH_HANG ||--o{ DON_HANG : dat
    NHAN_VIEN ||--o{ DON_HANG : xu_ly
    TRANG_THAI ||--o{ DON_HANG : hien_tai
    DON_HANG ||--|{ CHI_TIET_DON_HANG : gom
    DICH_VU ||--o{ CHI_TIET_DON_HANG : duoc_chon
    DON_HANG ||--o| THANH_TOAN : thanh_toan
    DON_HANG ||--o{ LICH_SU_TRANG_THAI : ghi_nhan
    TRANG_THAI ||--o{ LICH_SU_TRANG_THAI : trang_thai
    TAI_KHOAN o|--o{ LICH_SU_TRANG_THAI : cap_nhat
    KHACH_HANG ||--o{ THONG_BAO : nhan
    DON_HANG ||--o| THONG_BAO : phat_sinh
    KHACH_HANG o|--o| TAI_KHOAN : dang_nhap
    NHAN_VIEN o|--o| TAI_KHOAN : dang_nhap

    KHACH_HANG {
        int ma_kh PK
        string ho_ten
        string so_dien_thoai
        string email
        string dia_chi
    }
    NHAN_VIEN {
        int ma_nv PK
        string ho_ten
        string so_dien_thoai
        string chuc_vu
        bool trang_thai
    }
    TAI_KHOAN {
        int ma_tk PK
        string ten_dang_nhap UK
        string mat_khau
        string vai_tro
        int ma_kh FK
        int ma_nv FK
    }
    DICH_VU {
        int ma_dv PK
        string ten_dv
        decimal don_gia
        string don_vi_tinh
        bool trang_thai
    }
    TRANG_THAI {
        int ma_tt PK
        string ten_trang_thai UK
        int thu_tu UK
    }
    DON_HANG {
        int ma_dh PK
        int ma_kh FK
        int ma_nv FK
        int ma_tt FK
        datetime ngay_tao
        datetime ngay_hen_tra
        decimal tong_tien
    }
    CHI_TIET_DON_HANG {
        int ma_ctdh PK
        int ma_dh FK
        int ma_dv FK
        decimal khoi_luong
        decimal don_gia
        decimal thanh_tien
    }
    THANH_TOAN {
        int ma_thanh_toan PK
        int ma_dh FK, UK
        decimal so_tien
        string phuong_thuc
        string trang_thai
        datetime ngay_thanh_toan
    }
    LICH_SU_TRANG_THAI {
        int ma_ls PK
        int ma_dh FK
        int ma_tt FK
        int ma_tk FK
        string ghi_chu
        datetime ngay_cap_nhat
    }
    THONG_BAO {
        int ma_tb PK
        int ma_kh FK
        int ma_dh FK, UK
        string tieu_de
        string noi_dung
        bool da_doc
        datetime ngay_tao
    }
~~~
