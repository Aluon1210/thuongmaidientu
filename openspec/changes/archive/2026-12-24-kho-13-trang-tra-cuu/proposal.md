## Why

Phần tra cứu "còn hàng ở đâu" đã có ở máy chủ nhưng nhân viên chưa có trang để dùng.

## What Changes

- Trang quản trị `/admin/tra-cuu-con-hang`: quét mã hoặc gõ tên, chọn mặt hàng, xem cửa hàng còn hàng.

**Tác nhân:** mọi nhân viên. **Tiêu chí nghiệm thu:** cửa hàng của mọi chuỗi, gần nhất trước, kèm địa chỉ và điện thoại; không hiện giá vốn hay doanh thu.

**Ngoài phạm vi:** kho, đổi cách tính khoảng cách, thêm quyền.

## Năng lực bị đổi

- `tra-cuu-con-hang`

## Ảnh hưởng

`app/Filament/Pages/ConHang.php` (mới) và giao diện, `config/filament-shield.php`, `tests/`. Không đổi dữ liệu.
