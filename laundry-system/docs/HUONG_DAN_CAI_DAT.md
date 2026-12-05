# Hướng dẫn cài đặt

## 1. Chuẩn bị

- PHP 8 trở lên, bật extension `pdo_mysql`.
- MySQL hoặc MariaDB.
- Trình duyệt hiện đại có kết nối Internet để tải Bootstrap 5, Bootstrap Icons và Chart.js từ CDN.
- Chép thư mục `laundry-system` vào thư mục web. Code giao diện, thông báo và tên trạng thái dùng tiếng Việt.

## 2. Cài trên XAMPP

1. Cài và mở XAMPP Control Panel, bật **Apache** và **MySQL**.
2. Chép thư mục dự án vào `C:\xampp\htdocs\laundry-system`.
3. Mở `http://localhost/phpmyadmin`, chọn tab **Import**, chọn `database/laundry_management.sql`, sau đó bấm **Import**. File SQL tạo CSDL `laundry_management` và tám bảng.
4. Mở `config/database.php`. Thiết lập mặc định XAMPP là `localhost`, CSDL `laundry_management`, người dùng `root`, mật khẩu rỗng. Nếu bạn đặt mật khẩu MySQL thì sửa `DB_PASS`.
5. Kiểm tra `config/config.php`: `BASE_URL` mặc định là `/laundry-system`. Nếu đổi tên thư mục dự án, hãy sửa cho khớp.
6. Mở `http://localhost/laundry-system/`.

### Tài khoản mẫu

| Vai trò | Tên đăng nhập | Mật khẩu |
|---|---|---|
| Quản trị viên | `admin` | `admin123` |
| Nhân viên | `nhanvien1` | `nv123456` |
| Khách hàng | `khachhang1` | `kh123456` |

SQL chứa hash bcrypt riêng cho cả ba tài khoản mẫu. Đăng nhập kiểm tra mật khẩu bằng `password_verify()`. Khi thay tài khoản hoặc mật khẩu mẫu, tạo hash mới bằng `php -r "echo password_hash('mat-khau-cua-ban', PASSWORD_DEFAULT), PHP_EOL;"` trên máy có PHP rồi cập nhật giá trị trong `INSERT INTO TAI_KHOAN`.

## 3. Triển khai lên InfinityFree

1. Tạo website và MySQL Database trong bảng điều khiển InfinityFree. Nhà cung cấp sẽ cấp **tên CSDL, tên người dùng, máy chủ và mật khẩu** riêng.
2. Mở phpMyAdmin do bảng điều khiển cung cấp, chọn CSDL vừa tạo, vào **Import** và tải `database/laundry_management.sql` lên. Nếu tài khoản hosting không cho phép `CREATE DATABASE`, xóa hai dòng `CREATE DATABASE ...` và `USE laundry_management;` ở đầu file trước khi import.
3. Sửa `config/database.php` theo thông tin MySQL từ bảng điều khiển. Tên CSDL trên hosting thường có tiền tố tài khoản, vì vậy đổi cả `DB_NAME` cho đúng tên được cấp.
4. Tải nội dung thư mục dự án vào `htdocs` bằng File Manager hoặc FTP. Nếu đặt dự án trong thư mục con, sửa `BASE_URL` trong `config/config.php` thành đường dẫn đó, ví dụ `/laundry-system`; nếu nội dung nằm thẳng trong `htdocs`, dùng chuỗi rỗng `''`.
5. Mở tên miền để kiểm tra. Hosting miễn phí có thể giới hạn phiên bản PHP, dung lượng, tác vụ email và thời gian chạy; chọn PHP 8 nếu bảng điều khiển cho phép. Chức năng khôi phục mật khẩu qua email hiện là TODO vì cần cấu hình dịch vụ gửi thư.

## 4. Thông tin tiệm và phát triển tiếp

Sửa tên, địa chỉ, số điện thoại và ngưỡng báo trễ trong `config/settings.json`. Múi giờ mặc định là `Asia/Ho_Chi_Minh`. Thông tin kết nối và đường dẫn dự án nằm trong `config/database.php` và `config/config.php`.

Các trang quản lý khách hàng, đơn, dịch vụ, thanh toán, nhân viên, tài khoản và báo cáo hiện là khung có kiểm tra đăng nhập/vai trò, kèm TODO ghi rõ phần nghiệp vụ cần làm. Nền tảng đã có helper PDO, escape HTML `e()`, session, flash message, CSRF và API mẫu; khi hoàn thiện form ghi dữ liệu, tiếp tục dùng prepared statements và xác thực CSRF ở phía máy chủ.
