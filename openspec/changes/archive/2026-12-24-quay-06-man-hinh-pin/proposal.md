## Why

Phần máy chủ của mã PIN duyệt tại máy (`App\Actions\MaPin`) đã có nhưng quản lý chưa có chỗ nào để đặt PIN, nên chưa dùng được. Thẻ QUAY-06 mục 1.

## What Changes

- Trang Hồ sơ thêm khối "Mã PIN duyệt tại quầy" cho người có quyền duyệt: đặt và đổi PIN bằng mật khẩu đăng nhập.
- Menu tài khoản của trang quản trị thêm mục "Hồ sơ của tôi" (trước đây không có lối sang trang Hồ sơ).
- Không làm: hộp nhập PIN khi giảm giá, hủy đơn (mục 2, làm sau màn hình bán); không sửa phần máy chủ.

## Capabilities

### Modified Capabilities

- `quy-tac-duyet`: thêm yêu cầu về màn hình đặt mã PIN.

## Impact

Giao diện: `resources/views/pages/settings/`, `AdminPanelProvider`. Không đổi cấu trúc dữ liệu.
