# Đặc tả ca sử dụng

## Tác nhân

- **Quản trị viên:** quản lý danh mục, nhân viên, tài khoản, đơn hàng, cài đặt và báo cáo.
- **Nhân viên:** tra cứu khách hàng, tiếp nhận hoặc xử lý đơn, cập nhật trạng thái và ghi nhận thanh toán.
- **Khách hàng:** đăng ký, đăng nhập, đặt đơn, theo dõi đơn, xem thông báo và thanh toán mô phỏng.

## Ca sử dụng chính

| Mã | Ca sử dụng | Tác nhân | Kết quả |
| --- | --- | --- | --- |
| UC01 | Đăng nhập và phân quyền | Tất cả | Người dùng được chuyển đến khu vực phù hợp vai trò. |
| UC02 | Đăng ký khách hàng | Khách hàng | Tạo hồ sơ khách hàng và tài khoản có mật khẩu đã băm. |
| UC03 | Quản lý dịch vụ | Quản trị viên | Thêm, sửa, ẩn dịch vụ và đơn giá. |
| UC04 | Tạo đơn giặt ủi | Nhân viên, khách hàng | Lưu đơn, chi tiết dịch vụ, giá tại thời điểm đặt và khoản thanh toán chờ. |
| UC05 | Cập nhật tiến độ đơn | Nhân viên, quản trị viên | Chuyển đơn theo thứ tự trạng thái và lưu lịch sử cập nhật. |
| UC06 | Theo dõi đơn | Khách hàng | Chỉ xem đơn của tài khoản hiện tại, cùng tiến độ và lịch sử. |
| UC07 | Thông báo hoàn thành | Hệ thống, khách hàng | Tạo thông báo trong website khi đơn chuyển sang “Đã hoàn thành”. |
| UC08 | Ghi nhận thanh toán | Nhân viên, quản trị viên, khách hàng | Ghi nhận thanh toán mô phỏng và cập nhật hóa đơn. |
| UC09 | Xem báo cáo | Quản trị viên, nhân viên | Xem doanh thu, số đơn, đơn quá hạn và dịch vụ phổ biến. |

## Luồng tạo và xử lý đơn

1. Người dùng chọn khách hàng, dịch vụ, loại đồ, khối lượng và ngày hẹn trả.
2. Máy chủ đọc đơn giá hiện tại từ cơ sở dữ liệu, tính từng dòng và tổng tiền.
3. Ứng dụng tạo đơn ở trạng thái “Đã tiếp nhận”, lưu các dòng dịch vụ, thanh toán chờ và lịch sử ban đầu trong một giao dịch.
4. Nhân viên cập nhật lần lượt các trạng thái. Mỗi lần cập nhật được ghi lịch sử.
5. Khi đơn chuyển sang “Đã hoàn thành”, hệ thống tạo thông báo cho khách hàng. Khách có thể xem, đánh dấu đã đọc và mở trang theo dõi đơn.
6. Nhân viên hoặc khách ghi nhận thanh toán mô phỏng; hóa đơn có thể in từ trình duyệt.

## Quy tắc nghiệp vụ

- Khách hàng chỉ đọc và thanh toán đơn gắn với hồ sơ của chính mình.
- Đơn giá và thành tiền được lưu trong chi tiết đơn để việc đổi giá dịch vụ không làm thay đổi hóa đơn cũ.
- Trạng thái được chuyển theo thứ tự đã cấu hình trong bảng TRANG_THAI.
- Đơn quá hạn là đơn có thời gian hẹn trả đã qua nhưng chưa ở trạng thái “Đã giao”.
- Hệ thống không gọi cổng thanh toán, SMS hoặc email thật.
