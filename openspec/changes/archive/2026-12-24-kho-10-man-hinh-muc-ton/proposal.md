## Why

Máy chủ đã cho đặt mức tồn tối thiểu theo cửa hàng (KHO-10, `ChonSanPham::datMucToiThieu`) nhưng quản lý chưa có màn hình, nên bảng tổng quan chỉ báo được hàng đã hết.

## What Changes

- Trang "Mức tồn tối thiểu" (nhóm Hàng hóa): chọn cửa hàng, sửa mức ở nhiều dòng, bấm "Lưu" một lần (mục 1 của thẻ).
- Đối chiếu ô "Hết và sắp hết hàng" với mức mới đặt (mục 3).

**Tác nhân:** người có quyền `ChonHang:SanPham` (vai trò mẫu Quản lý; chủ luôn được). **Tiêu chí nghiệm thu:** đặt theo từng cửa hàng, sửa được nhiều dòng một lần; bảng tổng quan báo "Sắp hết" đúng mức.

**Ngoài phạm vi:** đặt mức cho kho, đổi nghiệp vụ hay quyền, đặt cùng một mức cho mọi dòng đã đánh dấu.

## Năng lực bị đổi

- `hang-cua-cua-hang`

## Ảnh hưởng

Trang mới, phần chọn cửa hàng tách khỏi `ChonHang` để hai trang dùng chung, `config/filament-shield.php` (loại trang khỏi quyền trang), `tests/`. Không đổi cấu trúc dữ liệu, không thêm thư viện.
