## Why

Máy chủ đã đối soát được và đã có quy tắc xem sổ kho, nhưng người dùng chưa có màn hình nào để xem.

## What Changes

- Trang "Sổ kho" (nhóm Kho): danh sách `bien_dong_kho` trong phạm vi, lọc theo cửa hàng, sản phẩm, ngày.
- Mỗi dòng mở được chứng từ gốc đã có màn hình (đơn trực tuyến, phiếu nhập).
- Cảnh báo đầu trang khi số tồn khác tổng sổ kho.

**Tác nhân:** người có quyền `ViewAny:BienDongKho` (chủ, Quản lý, Thủ kho, Kế toán). **Tiêu chí nghiệm thu:** mỗi dòng mở được chứng từ gốc; tồn khác tổng sổ kho thì hiện cảnh báo.

**Ngoài phạm vi:** màn hình phiếu chuyển kho, phiếu kiểm kê (KHO-06, KHO-11; dòng loại này chỉ hiện chữ); sửa số lệch; xuất tệp.

## Năng lực bị đổi

- `so-kho`

## Ảnh hưởng

`app/Filament/Resources/SoKho/`, `app/Models/BienDongKho.php` (thêm hai quan hệ chỉ đọc), `tests/`. Không đổi cấu trúc dữ liệu, không thêm thư viện.
