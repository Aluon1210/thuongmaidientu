# Đề xuất

## Why

Trang `/tai-khoan/don-hang` chỉ liệt kê mã đơn, trạng thái và tổng tiền: khách không nhận ra đơn đó mua gì, không lọc được theo trạng thái hay thời gian. Người yêu cầu muốn giống trang "Đơn hàng đã mua" của Thế Giới Di Động (ảnh gửi trong trao đổi ngày 23/12/2026).

## What Changes

- Các trang tài khoản (`/tai-khoan`, danh sách đơn, chi tiết đơn) có cột bên trái: tên, số điện thoại, điểm tích lũy, mục "Đơn hàng đã mua", "Thông tin của tôi", "Đăng xuất". Cột này thay hai nút chuyển trang hiện có.
- Danh sách đơn có tab trạng thái, lọc theo khoảng ngày và thẻ đơn có ảnh, tên món đầu tiên, mã đơn sao chép được, trạng thái có màu, "Xem chi tiết".

**Tác nhân:** khách đã đăng nhập. **Mục tiêu:** tìm lại đơn đã mua nhanh và thấy đơn đang ở bước nào.

**Vào từ đâu:** nút "Tài khoản" ở đầu trang, hoặc sau khi đặt hàng. **Luồng khác chịu tác động:** trang thông tin cá nhân và chi tiết đơn đổi bố cục; quyền xem đơn giữ nguyên.

**Ngoài phạm vi:** kho mã giảm giá và mã QR tải ứng dụng (không có trong nghiệp vụ); cách tích và đổi điểm (chưa có nghiệp vụ ghi điểm); khách tự hủy đơn; tìm theo tên hàng.

**Tiêu chí nghiệm thu:**

1. Bấm một tab chỉ còn đơn đúng trạng thái; địa chỉ trang giữ tab và khoảng ngày.
2. Mặc định hiện đơn của 12 tháng gần nhất; đổi khoảng ngày thì danh sách đổi theo, nhập ngược thì báo lỗi.
3. Thẻ đơn có ảnh và tên món đầu, số món còn lại, tổng tiền.
4. Không thấy được đơn của người khác.
5. Dùng được ở 375 px và bằng bàn phím.

## Năng lực

### Năng lực mới

- `don-hang-da-mua`: khách xem, lọc và nhận ra đơn đã mua của mình.

### Năng lực sửa đổi

Không có đặc tả chính nào đổi (`tai-khoan-khach` chưa lưu trữ; yêu cầu xem đơn ở đó vẫn đúng).

## Tác động

`resources/views/pages/⚡don-hang`, `⚡tai-khoan`, `⚡chi-tiet-don`, một thành phần cột tài khoản mới, `app/Support/DonCuaKhach.php`, `resources/css/cua-hang.css`, `tests/Feature/TaiKhoanKhachTest.php`. Không đổi cơ sở dữ liệu, không thêm thư viện, không đổi đường dẫn.
