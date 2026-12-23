# Thiết kế

## Context

Kết quả khảo sát (CodeGraph không kết nối được, dùng tìm kiếm thông thường):

- Tệp `2026_12_22_100000_create_org_units_table.php` đã tạo sẵn đơn vị gốc mã `DN`.
- `DatabaseSeeder` gọi `RoleSeeder` ở mọi môi trường và `DemoOrgSeeder` chỉ khi `local`.
- `OrgUnit` tự kiểm tra vị trí trong cây khi lưu (`ensureValidPlacement`), cột `code` không trùng, thuộc tính `coordinates` nhận chuỗi "vĩ độ, kinh độ".
- Nơi gọi dữ liệu mẫu: `OrgScopeTest` và `StaffProfileTest` gọi thẳng `RoleSeeder`, `DemoOrgSeeder`, không qua `DatabaseSeeder`, nên không bị tác động.

## Goals / Non-Goals

**Goals:** một lệnh nạp đủ vai trò, công ty và cửa hàng trên máy chủ mới; chạy lại an toàn.

**Non-Goals:** đồng bộ thay đổi từ tệp vào cây đang dùng; nhập từ Excel; sản phẩm; tài khoản.

## Decisions

1. **Dùng tệp dữ liệu mẫu, không dùng tệp thay đổi cơ sở dữ liệu.** Tệp thay đổi cơ sở dữ liệu chạy cả khi kiểm thử, dữ liệu thật sẽ lẫn vào đó.
2. **Dữ liệu là một hằng mảng trong `CongTySeeder`,** không thêm tệp JSON hay Excel. Danh sách khai theo thứ tự cha trước con, mỗi dòng gồm mã, tên, loại, mã cha, điện thoại, địa chỉ, tọa độ (ba mục sau được để trống).
3. **Chỉ nạp khi gốc chưa có đơn vị con.** So khớp từng mã rồi chỉ thêm mã thiếu sẽ làm sống lại đơn vị chủ đã xóa mỗi lần triển khai.
4. **Dùng `create` trong một giao dịch cơ sở dữ liệu.** Mã trùng hoặc đặt sai cấp thì lỗi và hủy toàn bộ; không cần viết thêm phần kiểm tra.
5. **`DatabaseSeeder` gọi theo `app()->isProduction()`.**

Luồng: `migrate` (tạo gốc) → `RoleSeeder` → `CongTySeeder` (đổi tên gốc, tạo đơn vị con) → người triển khai chạy `make:filament-user` và `shield:super-admin`. Quyền và cấu trúc dữ liệu không đổi.

## Risks / Trade-offs

- [Thông tin công ty, địa chỉ, điện thoại nằm trong mã nguồn] → chỉ đưa thông tin vốn công khai; không đưa mật khẩu hay dữ liệu cá nhân.
- [Thêm cửa hàng sau này không qua tệp] → thêm trong `/admin`.
- [Nạp sai thông tin] → sửa trong `/admin`; tên, địa chỉ sửa được, loại đơn vị thì không.

## Phê duyệt

Chưa duyệt. Trước khi triển khai cần: (1) chủ gửi thông tin công ty và danh sách đơn vị; (2) chủ xác nhận thiết kế này.
