# Hệ thống quản lý tiệm giặt ủi thông minh

Ứng dụng đồ án sinh viên dùng HTML, CSS, JavaScript thuần, Bootstrap 5, Chart.js, PHP 8 và MySQL. Giao diện tiếng Việt, có khu vực quản trị/nhân viên và cổng khách hàng.

> Khi mở đường dẫn gốc của dự án, khách chưa đăng nhập sẽ thấy trang giới thiệu và nút đăng nhập/đăng ký. Tài khoản đã đăng nhập được chuyển thẳng đến trang theo vai trò.

## Chức năng

- Lưu lịch sử từng lần chuyển trạng thái và thông báo trong website khi đơn hoàn thành.
- Quản lý khách hàng, nhân viên, tài khoản và danh mục dịch vụ.
- Lập đơn nhiều dịch vụ, tính lại giá ở máy chủ và theo dõi quy trình 7 trạng thái.
- Tra cứu thanh toán, thanh toán mô phỏng và in hóa đơn.
- Khách hàng tự đặt đơn, xem tiến độ và thanh toán đơn của chính mình.
- Dashboard có doanh thu 7 ngày, trạng thái đơn, đơn gần đây và cảnh báo trễ.
- Báo cáo theo ngày/tháng/năm, dịch vụ phổ biến, khách mới/khách quay lại và xuất CSV.
- Cài đặt thông tin tiệm và số giờ cảnh báo trong `config/settings.json`.

> Thanh toán trực tuyến chỉ mô phỏng; ứng dụng không kết nối ngân hàng và không thu tiền thật.

## Mô hình dữ liệu

Tệp SQL tạo 10 bảng: 8 bảng tài khoản, hồ sơ, dịch vụ, đơn hàng, chi tiết đơn, trạng thái và thanh toán; cùng 2 bảng hỗ trợ cho lịch sử trạng thái (LICH_SU_TRANG_THAI) và thông báo khách hàng (THONG_BAO). Hai bảng hỗ trợ lưu thời điểm cập nhật đơn và trạng thái đã đọc của thông báo hoàn thành.

## Yêu cầu

- PHP 8.x với phần mở rộng PDO MySQL.
- MySQL hoặc MariaDB; XAMPP có thể dùng ngay trên Windows.
- Trình duyệt hiện đại và kết nối Internet để tải Bootstrap, Bootstrap Icons, Chart.js từ CDN.

## Tài khoản mẫu

| Vai trò | Tên đăng nhập | Mật khẩu |
| --- | --- | --- |
| Quản trị viên | `admin` | `admin123` |
| Nhân viên | `nhanvien1` | `nv123456` |
| Khách hàng | `khachhang1` | `kh123456` |

Đổi mật khẩu demo trước khi đưa ứng dụng lên hosting công khai. Không dùng dữ liệu demo cho dịch vụ thật.

## Cài trên XAMPP

Nếu CSDL đã có dữ liệu riêng, hãy sao lưu trước khi import vì tệp SQL có các lệnh cập nhật dữ liệu mẫu theo mã cố định.

1. Cài XAMPP có PHP 8.x, mở XAMPP Control Panel rồi chạy **Apache** và **MySQL**.
2. Chép thư mục `laundry-system` vào `C:\xampp\htdocs\laundry-system`. Nếu giữ mã nguồn ở ổ khác, có thể tạo junction từ Command Prompt chạy quyền phù hợp:

   ```bat
   mklink /J C:\xampp\htdocs\laundry-system E:\giatuithongminhthanhhieu\laundry-system
   ```

3. Mở `http://localhost/phpmyadmin`, chọn tab **Import**, chọn `database/laundry_management.sql` rồi bấm **Import**. Tệp SQL tạo CSDL `laundry_management`, các bảng và dữ liệu mẫu.
4. Kiểm tra `config/database.php`. Cấu hình mặc định XAMPP thường là `DB_HOST = localhost`, `DB_NAME = laundry_management`, `DB_USER = root`, `DB_PASS = ''`.
5. `config/config.php` mặc định có `BASE_URL = '/laundry-system'`. Giữ nguyên nếu mở ứng dụng tại `http://localhost/laundry-system/`.
6. Mở `http://localhost/laundry-system/`, đăng nhập bằng một trong các tài khoản mẫu và thử luồng đặt đơn.

## Đưa lên InfinityFree

1. Tạo website và MySQL Database trong bảng điều khiển InfinityFree. Ghi lại **MySQL Host Name**, tên CSDL, tên người dùng và mật khẩu mà hosting cấp (tên CSDL/người dùng thường có tiền tố riêng).
2. Trong `config/database.php`, thay `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` bằng đúng thông tin đó. Giữ `DB_CHARSET = 'utf8mb4'`.
3. Tải mã nguồn lên thư mục web `htdocs` bằng File Manager hoặc FTP. Không tải thư mục `.git` và không đặt cấu hình nhạy cảm ở vị trí có thể tải trực tiếp.
4. Mở phpMyAdmin do InfinityFree cung cấp, chọn đúng CSDL trước khi import. Hosting miễn phí thường không cho chạy `CREATE DATABASE`; nếu Import báo lỗi ở dòng này, mở `database/laundry_management.sql`, bỏ hai dòng `CREATE DATABASE ...` và `USE laundry_management;`, lưu tạm bản đã sửa rồi import vào CSDL đang chọn.
5. Trong `config/config.php`, đặt `BASE_URL` theo vị trí ứng dụng:
   - Đặt trực tiếp ở thư mục gốc website: `define('BASE_URL', '');`
   - Đặt trong thư mục con `laundry-system`: `define('BASE_URL', '/laundry-system');`
6. Nếu cần chỉnh tên tiệm/cảnh báo, bảo đảm PHP có quyền ghi `config/settings.json`. Nên sao lưu tệp cấu hình trước khi cập nhật.
7. Mở domain, thử đăng nhập, tạo đơn, chuyển trạng thái, thanh toán mô phỏng và in hóa đơn. Kiểm tra nhật ký lỗi PHP nếu hosting trả trang lỗi.

## Cấu trúc chính

```text
laundry-system/
├── index.php
├── README.md
├── admin/
│   ├── dashboard.php
│   ├── accounts/ (index.php, add.php, edit.php, toggle.php)
│   ├── customers/ (index.php, add.php, edit.php, delete.php, history.php)
│   ├── employees/ (index.php, add.php, edit.php, delete.php)
│   ├── orders/ (index.php, create.php, detail.php, update-status.php)
│   ├── payments/ (index.php, pay.php, invoice.php)
│   ├── reports/ (index.php, export.php)
│   ├── services/ (index.php, add.php, edit.php, delete.php)
│   └── settings/index.php
├── api/ (calc-price.php, stats.php, check-late-orders.php, suggest-service.php)
├── assets/
│   ├── css/style.css
│   ├── js/ (main.js, charts.js, orders.js, customers.js)
│   └── images/logo.svg
├── auth/ (login.php, register.php, logout.php, forgot-password.php)
├── config/ (config.php, database.php, settings.json)
├── customer/ (dashboard.php, create-order.php, my-orders.php, track-order.php, pay.php, notifications.php)
├── database/laundry_management.sql
├── docs/ (HUONG_DAN_CAI_DAT.md, use-cases.md, erd.md)
└── includes/ (auth.php, functions.php, report-functions.php, header.php, sidebar.php, footer.php)
```

## Kiểm tra và xử lý lỗi thường gặp

- **Không kết nối được CSDL:** xác nhận MySQL đang chạy và thông tin trong `config/database.php` khớp với máy/hosting.
- **Trang báo không tìm thấy:** kiểm tra `BASE_URL` có khớp đường dẫn thư mục dự án hay không.
- **Biểu đồ không hiện:** kiểm tra kết nối CDN, đăng nhập đúng vai trò quản trị/nhân viên và mở API `api/stats.php` sau khi đăng nhập.
- **Không lưu được cài đặt trên hosting:** kiểm tra quyền ghi của `config/settings.json`; có thể cập nhật tệp bằng File Manager nếu hosting không cho PHP ghi.
- **CSV hiển thị sai dấu:** mở tệp bằng Excel hoặc ứng dụng hỗ trợ UTF-8; tệp được xuất kèm BOM UTF-8.
- **Cú pháp PHP:** tại thư mục dự án, chạy `php -l` trên từng tệp PHP; XAMPP Windows có thể gọi `C:\xampp\php\php.exe -l duong-dan\tep.php`.

Các trang ghi dữ liệu dùng PDO prepared statements, xác thực CSRF và kiểm tra vai trò. Cổng khách hàng giới hạn xem/theo dõi/thanh toán theo mã khách trong phiên đăng nhập.
