## Why

Thu ngân cần giảm giá trên đơn ngay khi thu tiền; giảm nhiều phải để lại lý do và quản lý được báo.

## What Changes

- Thu tiền tại quầy nhận giảm giá theo % hoặc số tiền; tổng phải trả, thanh toán và tiền thối tính sau giảm.
- Giảm vượt ngưỡng cấu hình thì bắt buộc lý do và gửi chuông cho người duyệt. Không có bước duyệt trước.
- Cột mới `don_hang.ly_do_giam_gia`.

## Capabilities

### New Capabilities

Không có.

### Modified Capabilities

- `ban-tai-quay`: thêm yêu cầu giảm giá trên đơn.

## Impact

`BanTaiQuay`, trait `ThuTien`, hộp "Thu tiền", tệp tạo bảng `don_hang`.
