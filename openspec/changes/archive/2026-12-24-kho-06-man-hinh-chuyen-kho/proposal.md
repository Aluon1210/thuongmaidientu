## Why

Phần chuyển kho đã có ở máy chủ nhưng chưa có màn hình để lập và xử lý phiếu.

## What Changes

- Trang `/admin/phieu-chuyen-kho`: danh sách, lập và sửa nháp, xem phiếu với các nút Gửi, Duyệt, Từ chối, Nhận, Hủy.
- Dòng chuyển kho ở Sổ kho mở được phiếu.

**Tác nhân:** thủ kho, quản lý (lập, nhận); người duyệt; kế toán (chỉ xem). **Tiêu chí nghiệm thu:** đi được từ nháp đến đã nhận trên màn hình; thiếu tồn thì báo và không xuất; không hiện giá vốn.

**Ngoài phạm vi:** danh sách mọi phiếu chờ duyệt (KHO-07), ô quét mã, ô số thực nhận, đổi phần máy chủ.

## Năng lực bị đổi

- `chuyen-kho`

## Ảnh hưởng

`app/Filament/Resources/PhieuChuyenKho/` (mới), `BienDongKho`, `SoKhoResource`, `config/filament-shield.php`, `tests/`. Không đổi dữ liệu.
