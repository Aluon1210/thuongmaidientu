# Proposal

## Why

Cấp trên chưa có cách đặt mục tiêu doanh số tháng cho cửa hàng, quản lý cửa hàng cũng chưa chia được mục tiêu đó cho từng nhân viên. Nhân viên và quản lý chỉ xem được số đã bán (BC-01) mà không biết mình đạt bao nhiêu phần trăm so với chỉ tiêu, nên không có căn cứ để thúc đẩy bán hàng trong tháng.

## What Changes

- Thêm bảng `chi_tieu_thang` lưu chỉ tiêu tháng của cửa hàng (nhân viên để trống) hoặc của từng nhân viên tại cửa hàng đó.
- Thêm cách đặt chỉ tiêu cho cửa hàng, chia chỉ tiêu cho nhân viên và đọc phần trăm đạt vào `BaoCaoBanHang`, dùng lại cách tính doanh số đã có ở BC-01 và BC-04.
- Thêm quyền `Dat:ChiTieuThang` cho vai trò Quản lý (đặt được cho đơn vị nào tùy theo phạm vi đơn vị đang phụ trách, giống các quyền theo phạm vi khác).
- Thêm hai màn hình: đặt chỉ tiêu cho cửa hàng và chia chỉ tiêu cho nhân viên trong cửa hàng.
- Thêm phần trăm đạt vào trang "Doanh số của tôi" đã có ở BC-01, cho cả chỉ tiêu cá nhân (nhân viên) và chỉ tiêu cửa hàng (quản lý xem thêm).

## Capabilities

### New Capabilities

- `chi-tieu-thang`: đặt chỉ tiêu doanh số tháng cho cửa hàng, chia cho nhân viên trong cửa hàng, và đọc phần trăm đạt theo doanh số thực tế.

### Modified Capabilities

(không có — trang "Doanh số của tôi" của BC-01 chưa có đặc tả OpenSpec riêng, phần thêm % đạt được mô tả trong đặc tả mới ở trên)

## Impact

- Cơ sở dữ liệu: bảng mới `chi_tieu_thang` (xem `co-so-du-lieu.md`).
- Máy chủ: thêm phương thức đặt/chia/đọc % đạt vào `App\Modules\BaoCao\Support\BaoCaoBanHang`; thêm quyền `Dat:ChiTieuThang` ở `RoleSeeder` và khai trong `config/filament-shield.php`.
- Giao diện: hai trang Filament mới trong `App\Modules\BaoCao\Filament\Pages`; sửa trang `DoanhSoCuaToi` (BC-01) để thêm khối % đạt.
- Không làm: chỉ tiêu theo nhóm hàng, thưởng tự động (thuộc BC-07).
