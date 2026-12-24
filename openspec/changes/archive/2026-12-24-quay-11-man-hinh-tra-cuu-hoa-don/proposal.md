## Why

Máy chủ đã tra được hóa đơn và bảo hành (`TraCuuHoaDon`) nhưng chưa có màn hình, nên nhân viên chưa dùng được. Khách mất hóa đơn vẫn cần tra bảo hành (thẻ QUAY-11, đợt 6).

## What Changes

- Trang quản trị "Tra cứu hóa đơn": một ô nhập theo số điện thoại, mã hóa đơn hoặc số sê-ri.

## Capabilities

### Modified Capabilities

- `tra-cuu-hoa-don`: thêm màn hình tra cứu.

## Impact

Thêm một trang Filament và giao diện của nó; thêm vào `pages.exclude` của `filament-shield`. Không sửa `TraCuuHoaDon`, quyền hay cơ sở dữ liệu.
