## Why

Chủ thấy mã PIN duyệt tại máy thêm rắc rối và làm chậm việc bán hàng. Phần này chưa màn hình bán nào dùng, nên bỏ lúc này là rẻ nhất.

## What Changes

- **Tác nhân:** thu ngân, quản lý, chủ.
- Bỏ chỗ đặt mã PIN trong trang Hồ sơ và phần kiểm PIN ở máy chủ. Không làm hộp nhập PIN (QUAY-06 mục 2).
- Quy tắc mới cho giảm giá vượt ngưỡng và hủy đơn đã thu tiền: thu ngân tự làm khi ca còn mở, bắt buộc ghi lý do, quản lý nhận chuông và xem lại sau. Hai việc này do QUAY-07, QUAY-08 làm.
- **Không làm:** giảm giá, hủy đơn, chuông báo; không đổi việc duyệt phiếu kho; không xóa cột `users.ma_pin`.
- **Nghiệm thu:** trang Hồ sơ không còn khối mã PIN; mã không còn nơi nào dùng PIN; duyệt phiếu nhập, chuyển kho, kiểm kê vẫn như cũ.

## Capabilities

### Modified Capabilities

- `quy-tac-duyet`: bỏ hai yêu cầu về mã PIN.
- `ban-hang`: đơn giảm giá vượt ngưỡng và đơn hủy không còn cần người duyệt; bỏ yêu cầu lưu mã PIN.

## Impact

`MaPin`, thành phần `pages::settings.ma-pin` và kiểm thử của chúng bị xóa. Trang Cài đặt đổi một câu mô tả ngưỡng.
