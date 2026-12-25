# Đề xuất

## Why

Khách trả bằng chuyển khoản phải tự gõ số tài khoản, số tiền và nội dung, dễ sai; nhân viên có thể đưa mã QR cá nhân. Chủ đã chốt tự viết mã QR, không thuê dịch vụ (24/12/2026).

## What Changes

- Thu ngân chọn "Chuyển khoản" trong hộp thu tiền thì thấy mã QR đúng số tiền của khoản đó, chỉ vào tài khoản công ty.
- Chủ đặt tài khoản nhận tiền ở trang Cài đặt; mỗi lần đổi có nhật ký. Người khác được vào trang Cài đặt cũng không thấy và không đổi được phần này.
- Chưa đặt tài khoản thì hộp thu tiền báo rõ, không vẽ mã; các cách trả khác không đổi.
- Không làm: tự kết luận khách đã trả tiền (QUAY-16), trang web (WEB-03), đăng ký dịch vụ QR.

## Capabilities

### New Capabilities

- `ma-qr-chuyen-khoan`: tài khoản nhận tiền của công ty và mã QR chuyển khoản theo khoản trả.

### Modified Capabilities

(không có)

## Impact

Thêm ba dòng trong bảng `settings`; `MaQrChuyenKhoan` (mới), `BusinessSettings`, `ManageBusinessSettings`, `ThuTien`, `partials/thu-tien`; khai báo `chillerlan/php-qrcode` đang có sẵn trong `composer.json`.
