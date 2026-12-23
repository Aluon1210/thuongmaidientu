## Why

Máy chủ đã chia khối số liệu theo quyền, nhưng trang đầu vẫn một bố cục chung: quản lý phải lướt qua tiền mới tới việc cần làm, thủ kho thấy bảng chỉ rộng nửa màn hình, người không có quyền nào thấy trang trống không giải thích.

## What Changes

- Bố cục theo vai trò (mục 3 của thẻ) và thử ở 375 điểm ảnh (mục 4). Không thêm, bớt khối.

**Tác nhân:** chủ, quản lý, kế toán, thu ngân, thủ kho. **Tiêu chí nghiệm thu:** chủ, quản lý, nhân viên thấy ba bảng khác nhau; kế toán như hiện nay; nhân viên không thấy tiền; doanh thu trùng "Xếp hạng cửa hàng".

**Ngoài phạm vi:** biểu đồ theo ngày (BC-04), ô chờ duyệt (BC-05).

## Năng lực bị đổi

- `bang-tong-quan`

## Ảnh hưởng

`app/Filament/Pages/TongQuan.php`, `app/Filament/Widgets/`, `app/Support/BangTongQuan.php`, `tests/`. Không đổi dữ liệu, quyền hay cách tính.
