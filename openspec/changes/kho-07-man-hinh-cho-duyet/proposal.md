## Why

Máy chủ đã gom được phiếu chờ duyệt (thẻ KHO-07) nhưng chưa có màn hình, và người duyệt không được báo.

## What Changes

- Trang "Chờ duyệt" trong nhóm "Kho", có số đếm trên trình đơn; mở từng phiếu để duyệt.
- Chuông báo khi phiếu nhập hàng, chuyển kho, kiểm kê chuyển sang chờ duyệt.

## Capabilities

### New Capabilities

Không có.

### Modified Capabilities

- `quy-tac-duyet`: thêm màn hình và chuông báo.

## Impact

Trang quản trị mới, `ChoDuyet`, ba màn hình phiếu nơi gửi duyệt, `config/filament-shield.php`. Không đổi cấu trúc dữ liệu.
