## Why

Thẻ WEB-04: máy chủ đã chuyển được đơn (`XuLyDonHang::chuyen()`) nhưng màn hình đơn chưa có nút.

## What Changes

- Màn hình đơn: nút "Chuyển cửa hàng khác" và hộp chọn cửa hàng nhận.
- Người đang mở đơn mà đơn bị người khác chuyển đi thì được báo và không làm gì trên đơn.

## Capabilities

### New Capabilities

### Modified Capabilities
- `chuyen-don`: thêm yêu cầu cho màn hình đơn.

## Impact

`ViewDonHang`, kiểm thử `ChuyenDonManHinhTest`. Không đổi nghiệp vụ, quyền hay dữ liệu.
