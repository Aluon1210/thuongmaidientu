## Why

Khách cần gắn số điện thoại vào tài khoản để xem đơn mua tại quầy. Máy chủ thật đang khóa việc này vì chưa có dịch vụ tin nhắn.

## What Changes

- Hệ thống tự sinh mã 6 số và gửi qua email của tài khoản. Không ai phải duyệt (chủ chốt 25/12/2026).
- Khách gõ tay số điện thoại. Số đã có hồ sơ thì quét hoặc nhập thêm mã trên hóa đơn mua tại quầy.
- Bỏ lớp `TinNhan`. Không có bảng, quyền hay cài đặt mới.
- **Không làm:** gửi tin nhắn, nhân viên xác nhận, tự gỡ số khỏi tài khoản khác.

## Capabilities

### Modified Capabilities

- `tai-khoan-khach`: đổi cách xác minh số điện thoại.

## Impact

`XacMinhSoDienThoai`, `MaXacMinhSo` (mới), `pages/tai-khoan`, `TaiKhoanKhachTest`; xóa `TinNhan`.
