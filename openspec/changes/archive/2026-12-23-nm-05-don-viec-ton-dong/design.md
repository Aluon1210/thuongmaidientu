# Thiết kế

## Khảo sát

- Điểm vào duy nhất ghi phân công là `User::syncAssignments()`, gọi từ `UserForm` (trang thêm và sửa nhân viên). `DemoOrgSeeder` (dữ liệu mẫu cho máy dev) ghi thẳng qua quan hệ `assignments()`, không qua phép chặn.
- `User::canAssign()` còn được `User::canManageStaff()` dùng để xét **mọi** phân công cũ. Đặt phép chặn vào đó thì quản lý không sửa được nhân viên đang có phân công ở đơn vị đã tắt.
- `canHaveChildren`, `allowedChildren`: tìm trong `app`, `database`, `tests`, `routes`, `resources` không có nơi gọi.
- `OrgUnit::ensureValidPlacement()` đã chạy mỗi lần lưu đơn vị; mới có kiểm thử cho xóa đơn vị và gắn tỉnh.
- CodeGraph không kết nối được, đã tìm bằng công cụ tìm văn bản.

## Quyết định

- Chặn trong `User::syncAssignments()`: chỉ xét dòng có cặp (đơn vị, vai trò) chưa tồn tại. Ném `ValidationException`, khóa `assignments`, theo quy ước ở `docs/api-contract.md`. Phép kiểm quyền (`AuthorizationException`) giữ nguyên và chạy trước.
- `UserForm` dùng lại `OrgUnit::treeOptions()` với bộ lọc sẵn có. Đơn vị đã tắt chỉ hiện khi đang là nơi làm của người đó, kèm chữ "đã ngừng hoạt động", và ô vai trò chỉ còn vai trò đang giữ.
- Không đổi thành phần giao diện, bố cục hay cấu trúc dữ liệu, nên không cần khảo sát giao diện ngoài. Đã gọi kỹ năng `thiet-ke-chuc-nang`.

## Phê duyệt

Chủ dự án duyệt ngày 23/12/2026 trong phiên Claude Code của con 1, câu xác nhận "Làm trọn NM-05", cho kế hoạch đã trình: các việc sẽ làm, file sẽ sửa, cách kiểm tra và hai giả định (chỉ xét trạng thái của chính đơn vị; đổi vai trò tại đơn vị đã tắt tính là gán mới).

## Kết quả rà soát và kiểm thử (23/12/2026)

- `PhanCongDonViTest` (5 kiểm thử) và `DatDonViTrongCayTest` (4 kiểm thử) đạt; trước khi sửa mã, 4 kiểm thử phân công không đạt.
- Trên `khoinghiep-con1.test`, tắt tạm cửa hàng A02 rồi đã bật lại:
  - Chủ: sửa và lưu được nhân viên đang có phân công tại A02; dòng đó ghi "đã ngừng hoạt động" và chỉ còn vai trò đang giữ; nhân viên khác không chọn được A02. Xem ở 375, 768, 1440px.
  - Quản lý chuỗi A: danh sách nơi làm không có A02 (1440px).
  - Quản lý cửa hàng A01: chỉ thấy A01; mở thẳng nhân viên ngoài phạm vi bị 404, mở hồ sơ của chính mình bị 403 (1440px).
- Không đổi cấu trúc dữ liệu, không đổi trang khách.
