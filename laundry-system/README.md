# Hệ thống quản lý tiệm giặt ủi thông minh

Website đồ án dùng PHP 8, MySQL, HTML, CSS và JavaScript. Giao diện tiếng Việt hỗ trợ quản trị viên, nhân viên và khách hàng.

## Chức năng chính

- Quản lý tài khoản, khách hàng, nhân viên và dịch vụ.
- Tạo đơn giặt ủi, tính tiền theo giá dịch vụ và khối lượng, lưu đơn giá tại thời điểm đặt.
- Cập nhật tiến độ qua bảy trạng thái, xem lịch sử theo từng đơn và cảnh báo đơn quá hạn.
- Thông báo trong website khi đơn hoàn thành.
- Mô phỏng thanh toán, in hóa đơn, dashboard và báo cáo doanh thu.

## Tài khoản trình diễn

| Vai trò | Tên đăng nhập | Mật khẩu |
| --- | --- | --- |
| Quản trị viên | admin | admin123 |
| Nhân viên | nhanvien1 | nv123456 |
| Khách hàng | khachhang1 | kh123456 |

Đây là tài khoản dữ liệu mẫu. Hãy đổi mật khẩu trước khi dùng trên hosting công khai.

## Chạy trên máy cá nhân

1. Cài XAMPP có PHP 8 và MySQL, rồi bật Apache và MySQL.
2. Đặt thư mục dự án tại C:\xampp\htdocs\laundry-system hoặc tạo đường dẫn web trỏ đến thư mục này.
3. Import database/laundry_management.sql bằng phpMyAdmin. Tệp sẽ tạo cơ sở dữ liệu, 10 bảng và dữ liệu mẫu. Nếu CSDL đã có dữ liệu riêng, hãy sao lưu trước khi import vì tệp có các lệnh cập nhật dữ liệu mẫu theo mã cố định.
4. Kiểm tra thông tin MySQL trong config/database.php.
5. Mở http://localhost/laundry-system/.

Tài khoản mẫu và các bước cài đặt chi tiết có trong [hướng dẫn cài đặt](docs/HUONG_DAN_CAI_DAT.md).

Thanh toán chỉ dùng để trình diễn, không kết nối ngân hàng hay cổng thanh toán thật.
