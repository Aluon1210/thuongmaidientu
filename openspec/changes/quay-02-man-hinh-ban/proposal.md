## Why

Máy chủ đã tìm được hàng, giá và số còn cho quầy (thẻ QUAY-02, mục 4) nhưng thu ngân chưa có màn hình để quét và gom giỏ.

## What Changes

- Trang "Bán hàng" trong nhóm "Bán hàng": ô quét, tìm theo tên, giỏ, tổng tiền, xóa cả giỏ (mục 1, 2, 3 và phần màn hình của mục 5).
- `HangTaiQuay::gio` báo thêm dòng nào không còn bán được (`con_ban`) để màn hình bỏ khỏi giỏ.
- **Không làm:** thu tiền, ghi đơn, trừ tồn (QUAY-03), giảm giá (QUAY-07), in hóa đơn (QUAY-05), quyền bán riêng (QUAY-04).

## Capabilities

### New Capabilities

Không có.

### Modified Capabilities

- `ban-tai-quay`: thêm màn hình bán.

## Impact

Trang quản trị mới `/admin/ban-hang`, `config/filament-shield.php`, `app/Support/HangTaiQuay.php`. Không đổi cấu trúc dữ liệu, không thêm quyền, không thêm thư viện.
