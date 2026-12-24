## Why

Phiếu kiểm kê đã có ở máy chủ nhưng chưa ai dùng được: chưa có màn hình đếm, chưa thấy chỗ lệch trước khi gửi, sổ kho chưa mở được phiếu.

## What Changes

- Màn hình danh sách phiếu kiểm kê, lập phiếu, đếm bằng máy quét hoặc gõ số, danh sách lệch trước khi gửi, gửi, hủy, duyệt, từ chối.
- Dòng sổ kho `phieu_kiem_ke` mở được phiếu.
- Bốn quyền kiểm kê chuyển từ `custom_permissions` sang thẻ tài nguyên.

**Tác nhân:** thủ kho, quản lý, kế toán (chỉ xem), chủ. **Tiêu chí nghiệm thu:** đếm bằng máy quét hoặc gõ số; chênh lệch phải duyệt mới vào tồn; quét trùng thì cộng dồn; hai người cùng đếm không âm thầm mất số.

**Ngoài phạm vi:** nhắc kiểm kê (KHO-12), đổi cách tính chênh lệch.

## Năng lực bị đổi

- `kiem-ke`

## Ảnh hưởng

`app/Filament/Resources/PhieuKiemKe/` (mới), `SoKhoResource`, `BienDongKho`, `config/filament-shield.php`, `resources/views/filament/`, `tests/`. Không đổi cấu trúc dữ liệu.
