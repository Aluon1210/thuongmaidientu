## Vì sao

Thẻ KHO-05: các vai trò mẫu chưa có quyền kho, nên hiện chỉ chủ nhập hàng, chi trả và xem sổ kho được.

## Thay đổi

- `RoleSeeder` cấp quyền nhà cung cấp, phiếu nhập, phiếu chi, sổ kho cho Thủ kho, Kế toán, Quản lý; Thủ kho và Quản lý được xem sản phẩm.
- Quản lý có đủ mọi quyền của Thủ kho và Kế toán.
- Khai báo quyền phiếu chi và sổ kho với Shield để việc sửa vai trò không làm mất chúng.

Không làm: màn hình phiếu chi và sổ kho (con 1), quyền xóa, nhập tồn đầu kỳ, quyền của Thu ngân.

## Năng lực

### Mới

- `quyen-kho`: quyền kho của các vai trò mẫu.

### Sửa

Không có.

## Ảnh hưởng

`database/seeders/RoleSeeder.php`, `config/filament-shield.php`, kiểm thử, tài liệu. Không đổi cấu trúc dữ liệu. Chạy `RoleSeeder` trên cơ sở dữ liệu đang dùng thì người đang giữ vai trò mẫu có quyền ngay.
