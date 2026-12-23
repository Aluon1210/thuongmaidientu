## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Dùng lại: `RoleSeeder` (chỉ thêm quyền), các quy tắc phân quyền đã có, `custom_permissions` của Shield.

## Quyết định

| Việc | Thủ kho | Kế toán | Quản lý |
|---|---|---|---|
| Nhà cung cấp: xem | có | có | có |
| Nhà cung cấp: thêm, sửa (cấp công ty) | không | có | có |
| Phiếu nhập: xem | có | có | có |
| Phiếu nhập: lập, sửa, hoàn thành | có | không | có |
| Phiếu chi và công nợ: xem, ghi (cấp công ty) | không | có | có |
| Sổ kho: xem | có | có | có |
| Sản phẩm: xem | có | không | có |

- Danh sách quyền của Quản lý ghép từ danh sách của Thủ kho và Kế toán, nên luôn là tập bao.
- Trang sửa vai trò của Shield chỉ giữ quyền có trong biểu mẫu. Phiếu chi và sổ kho chưa có tài nguyên Filament nên khai ở `custom_permissions`.

## Rủi ro

Khi có tài nguyên Filament cho phiếu chi hoặc sổ kho thì gỡ mục tương ứng khỏi `custom_permissions`, nếu không một quyền hiện hai chỗ và bỏ chọn một chỗ không có tác dụng.

## Phê duyệt

**Đã duyệt ngày 24/12/2026** trong phiên Con 2. Người yêu cầu trả lời "Kèm xem sản phẩm: theo bảng, Thủ kho và Quản lý xem sản phẩm; chạy RoleSeeder trên khoinghiep".
