# Design

## Context

`OrgUnitForm` khóa ô `parent_id` khi người sửa không được đổi, nhưng ô bị khóa vẫn bị kiểm tra theo danh sách lựa chọn. Danh sách chỉ thêm đơn vị cha ngoài phạm vi cho quản lý tỉnh, nên quản lý cửa hàng, chuỗi, vùng sửa chính đơn vị mình thì bị từ chối. Điều kiện khóa và điều kiện chọn danh sách đang viết ở hai nơi và lệch nhau.

Đường đi đã đối chiếu: `OrgUnitResource::getEloquentQuery` chặn mở đơn vị ngoài phạm vi (404); `OrgUnitPolicy::update` kiểm `canAccessUnit`; `SetActiveOrgUnit` đặt đơn vị đang làm. Ô bị `disabled` không được Filament ghi xuống (`QuanLyTinhTest` đang dựa vào điều này). Trang tạo mới không bị ảnh hưởng.

## Goals / Non-Goals

**Goals:** một điều kiện "khóa đơn vị cha" dùng cho cả danh sách lựa chọn lẫn trạng thái khóa.

**Non-Goals:** đổi `OrgUnitPolicy`, cây đơn vị, quyền vai trò, mô hình `OrgUnit`.

## Decisions

- Gộp điều kiện vào một hàm trong `OrgUnitForm`: khi khóa, danh sách chỉ gồm đơn vị cha hiện có. Giá trị khác gửi lên bị từ chối bằng lỗi ở ô, giống hành vi đã có của quản lý tỉnh; ô khóa cũng không được ghi.
  - Bỏ phương án thêm đơn vị cha vào `OrgUnit::treeOptions`: nới phạm vi ở nơi nhiều màn dùng chung.
  - Bỏ phương án tắt kiểm tra ô khi khóa: không cần thiết và làm yếu lớp kiểm ở máy chủ.

## Risks / Trade-offs

- [Người bị khóa thấy tên đơn vị cha ngoài phạm vi] → chỉ là tên, quản lý tỉnh đã thấy như vậy.

## Phê duyệt

Phiên điều phối giao thẻ NM-12 (28/12/2026), chuyển lời chủ: làm luôn, tự duyệt hồ sơ, câu hỏi thiết kế tự chọn phương án an toàn. Đã tự duyệt nội dung trên ngày 28/12/2026.

Giao diện: đã đọc kỹ năng `thiet-ke-chuc-nang`; sửa đổi cục bộ, không thêm thành phần hay bố cục mới nên không gọi thêm kỹ năng tạo hình.

## Kết quả kiểm chứng (28/12/2026)

- Trước khi sửa: `test_manager_can_save_own_unit_but_not_move_it` trượt với lỗi "Thuộc đơn vị không hợp lệ".
- Sau khi sửa: `php artisan test --filter='OrgScopeTest|QuanLyTinhTest|CuaHangNhanDonTest|DonHangAdminTest'` đạt 40/40; Pint và PHPStan trên tệp đã sửa đạt.
- Chưa kiểm: thao tác tay trên trình duyệt thật; chưa chạy trọn bộ kiểm thử (phiên điều phối chạy lúc gộp).
