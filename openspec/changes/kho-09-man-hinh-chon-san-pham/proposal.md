## Why

Máy chủ đã cho cửa hàng chọn sản phẩm (KHO-09) nhưng quản lý chưa có màn hình để chọn.

## What Changes

- Trang "Chọn hàng cho cửa hàng" (nhóm Hàng hóa): xem danh mục chung, đánh dấu mặt hàng, đưa vào cửa hàng (mục 1 của thẻ).

**Tác nhân:** người có quyền `ChonHang:SanPham` (vai trò mẫu Quản lý; chủ luôn được). **Tiêu chí nghiệm thu:** chọn từ danh mục chung, mỗi biến thể có một dòng tồn bằng 0; không tạo được sản phẩm mới.

**Ngoài phạm vi:** bỏ chọn, mức tồn tối thiểu (KHO-10), lọc theo tình trạng đã chọn.

## Năng lực bị đổi

- `hang-cua-cua-hang`

## Ảnh hưởng

`app/Filament/Pages/ChonHang.php`, `config/filament-shield.php` (loại trang khỏi quyền trang), `tests/`. Không đổi cấu trúc dữ liệu, không thêm thư viện.
