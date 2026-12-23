# Thiết kế

## Context

- Cây tổ chức `org_units` (nested set): Doanh nghiệp → Chuỗi → Vùng → Cửa hàng. Phạm vi = đơn vị đang làm và con cháu.
- Phạm vi được tính ở `OrgUnit::queryVisibleTo`, `User::canAccessUnit`, `User::canAssign` (vai trò ngang mình chỉ gán ở đơn vị con) và bộ lọc đơn vị trong `UsersTable`.
- `don_hang` có `don_vi_id`, `trang_thai`, `tong_tien`, `hoan_thanh_luc` và chỉ mục `(don_vi_id, hoan_thanh_luc)`.
- Kỹ năng đã gọi: `thiet-ke-chuc-nang` (đầu phiên). Tham khảo `tham-khao/giao-dien-mau/quan-tri-vung.html`: quản lý vùng so sánh cửa hàng.

## Goals / Non-Goals

**Goals:** quản lý tỉnh xuyên chuỗi mà không đổi phạm vi của người khác; xếp hạng theo doanh thu.

**Non-Goals:** xem "Ngoài phạm vi" trong đề xuất.

## Decisions

1. **Tỉnh là loại đơn vị mới (`province`), chỉ đặt dưới doanh nghiệp, không có đơn vị con trong cây.** Cửa hàng gắn tỉnh qua cột mới `org_units.province_id` (khóa ngoại, cho trống). Đã cân nhắc: đảo cây thành Tỉnh → Cửa hàng (quản lý chuỗi mất phạm vi); cho một người dùng nhiều phân công cùng lúc (đổi nguyên tắc "một nơi đang làm").
2. **Một chỗ tính phạm vi.** `queryVisibleTo` thêm điều kiện: đơn vị đang làm là tỉnh thì gồm cả cửa hàng có `province_id` bằng nó. `canAccessUnit` và `canAssign` dùng chung quy tắc này; "đơn vị cấp dưới" của tỉnh là các cửa hàng ấy. Bộ lọc nhân viên theo đơn vị cũng vậy.
3. **Quản lý tỉnh dùng vai trò "Quản lý" sẵn có.** Vai trò ít quyền hơn sẽ không bổ nhiệm được quản lý cửa hàng (chống tự nâng quyền).
4. **Đơn vị tỉnh không được tạo hay chuyển đơn vị.** Quản lý tỉnh sửa được thông tin cửa hàng (tên, điện thoại, địa chỉ, tọa độ, bật tắt); ô "Thuộc đơn vị" và "Tỉnh" bị khóa; không xóa cửa hàng.
5. **Chỉ chủ đặt tỉnh cho cửa hàng**, vì đó là trao quyền xem cửa hàng. Kiểm tra ở máy chủ khi lưu, không chỉ ở biểu mẫu.
6. **Xếp hạng là một trang Filament**, quyền `View:XepHangCuaHang`; mặc định cho "Quản lý" và "Kế toán". Tính bằng một truy vấn gộp theo `don_vi_id`. Số đơn chỉ đếm đơn có `don_goc_id` trống (đơn bán, không đếm đơn trả).

## Màn hình

| Màn hình | Thay đổi |
|---|---|
| Đơn vị (tạo, sửa) | loại "Tỉnh / Thành phố"; ô "Tỉnh" ở cửa hàng, chỉ chủ sửa được |
| Đơn vị (danh sách) | cột "Tỉnh" |
| Xếp hạng cửa hàng (nhóm "Báo cáo") | hạng, mã, cửa hàng, chuỗi, tỉnh, số đơn, doanh thu; lọc kỳ (tháng này, tháng trước, khoảng ngày), chủ lọc thêm theo tỉnh; chưa có doanh thu thì ghi rõ |

## Dữ liệu và quyền

- Sửa thẳng tệp tạo bảng `org_units` (chưa chạy thật). Máy phát triển: thêm cột bằng một lệnh `ALTER TABLE`, **không** dựng lại cơ sở dữ liệu để khỏi mất dữ liệu đang có.
- Cửa hàng hiện có chưa gắn tỉnh cho đến khi chủ chọn. `DemoOrgSeeder` thêm tỉnh, một cửa hàng chuỗi B ở Hà Nội và tài khoản `ql.hanoi@example.com` để thử.

## Risks / Trade-offs

- [Sửa phần phân quyền dùng chung] → chạy `OrgScopeTest` và thêm kiểm thử cho tỉnh, gồm mở thẳng bản ghi.
- [Quản lý tỉnh dùng vai trò "Quản lý" nên được cả các quyền thêm sau này, như xử lý đơn trực tuyến] → chấp nhận, đúng vai trò cấp trên của quản lý cửa hàng.
- [Thay đổi `man-hinh-don-truc-tuyen` chưa viết mã] → phải lọc đơn bằng `queryVisibleTo` để quản lý tỉnh thấy đúng.
- [Bảng xếp hạng toàn số 0] → cho đến khi có đơn hoàn thành.

## Rà soát và kiểm chứng (23/12/2026)

- `php artisan test` (162 đạt), Pint, PHPStan đều đạt.
- Máy phát triển: thêm cột `province_id` bằng `Schema::table` (không dựng lại cơ sở dữ liệu), chạy `RoleSeeder` và `DemoOrgSeeder`.
- Trên `http://khoinghiep.test/admin` bằng Playwright: quản lý tỉnh Hà Nội thấy A01, A02, B02 và nhân viên của chúng, không có nút tạo đơn vị; trang xếp hạng liệt kê ba cửa hàng của hai chuỗi với 0đ. Chủ thấy ô "Tỉnh / Thành phố" ở trang sửa cửa hàng.
- Chưa kiểm trên trình duyệt: bộ lọc kỳ, xếp hạng khi có doanh thu (mới kiểm bằng kiểm thử), bổ nhiệm quản lý cửa hàng qua biểu mẫu (mới kiểm quy tắc), màn hình hẹp.

## Phê duyệt

Người yêu cầu đã chốt ngày 23/12/2026: quản lý tỉnh quản "Mọi chuỗi trong tỉnh", đo bằng "Doanh thu". Sau đó người yêu cầu trả lời "Duyệt" cho câu hỏi "Bạn duyệt thiết kế quản lý tỉnh này để mình viết mã chứ?", áp dụng cho đề xuất, đặc tả, thiết kế và danh sách việc.
