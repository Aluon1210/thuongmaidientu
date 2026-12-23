## Why

Khách đặt nhầm phải gọi điện nhờ cửa hàng hủy. Thẻ WEB-05: khách tự hủy được đơn khi cửa hàng chưa xác nhận; hai bên bấm cùng lúc thì một bên được.

## What Changes

- Trang chi tiết đơn của khách có "Hủy đơn" khi đơn còn chờ xác nhận. Lý do không bắt buộc.
- Chỉ tài khoản đã đặt đơn trên trang web hủy được.
- Cửa hàng nhận thông báo khi khách hủy.
- Không gửi thư hay tin nhắn, không hủy sau khi đã xác nhận, không hoàn tiền, không sửa trang quản trị, không đổi cấu trúc dữ liệu.

## Capabilities

### New Capabilities

Không có.

### Modified Capabilities

- `xu-ly-don-truc-tuyen`: thêm yêu cầu khách tự hủy đơn chờ xác nhận.

## Impact

`app/Actions/XuLyDonHang.php`, `app/Actions/DatHang.php` (dùng chung hàm báo cửa hàng), trang `⚡chi-tiet-don`, `resources/css/cua-hang.css`, kiểm thử, `docs/nghiep-vu.md`.
