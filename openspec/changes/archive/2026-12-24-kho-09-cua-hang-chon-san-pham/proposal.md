# Đề xuất: KHO-09 Cửa hàng chọn sản phẩm

## Why

Quản lý cửa hàng cần đưa hàng từ danh mục chung vào cửa hàng mình trước khi hàng thật về. Cách lưu đã chốt: tạo dòng `ton_kho` số lượng 0. Nhưng tồn đầu kỳ hiện chặn theo dòng tồn, nên chọn xong là không nhập được tồn đầu kỳ.

## What Changes

- Nghiệp vụ `ChonSanPham`: tạo dòng tồn bằng 0 cho các biến thể được chọn (mục 2).
- Quyền mới `ChonHang:SanPham`, vai trò mẫu Quản lý được cấp.
- Tồn đầu kỳ xét theo sổ kho, không theo dòng tồn; hộp nhập trên trang sửa sản phẩm lọc theo cùng điều kiện (mục 3).
- Kiểm thử chọn sản phẩm rồi nhập tồn đầu kỳ (mục 4).

Không làm: trang chọn sản phẩm (mục 1, CON 1), bỏ chọn sản phẩm, mức tồn tối thiểu (KHO-10).

## Capabilities

### New Capabilities

- `hang-cua-cua-hang`: cửa hàng chọn sản phẩm từ danh mục chung.

### Modified Capabilities

- `quan-tri-san-pham`: tồn đầu kỳ nhập một lần theo sổ kho.

## Impact

`app/Actions`, `SanPhamPolicy`, `RoleSeeder`, `config/filament-shield.php`, `EditSanPham`. Không đổi cấu trúc dữ liệu. Máy đã có dữ liệu phải chạy lại `RoleSeeder`.
