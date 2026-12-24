## Why

Máy chủ đã có mô hình khách hàng, quyền, chặn xóa và lịch sử mua (thẻ KH-01 mục 1, 4), nhưng chưa có màn hình nên quản lý chưa tra được khách.

## What Changes

- Trang quản trị "Khách hàng": danh sách tìm theo số điện thoại, trang xem (thông tin, điểm, lịch sử mua, bảo hành) và trang sửa.

## Capabilities

### Modified Capabilities

- `khach-hang-than-thiet`: thêm màn hình khách hàng.

## Impact

Một tài nguyên Filament; bốn quyền `*:KhachHang` chuyển từ `custom_permissions` sang `resources.manage`, tên không đổi. Không sửa mô hình, `LichSuMua`, cơ sở dữ liệu.
