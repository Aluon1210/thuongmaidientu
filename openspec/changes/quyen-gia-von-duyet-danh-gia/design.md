# Thiết kế

## Context

Khảo sát bằng tìm kiếm văn bản và đọc mã (worktree không có chỉ mục CodeGraph). Giá vốn hoặc giá nhập tới người dùng ở: `SoKhoResource` (cột `gia_von`), `SoLieuTongQuan` ("Lãi gộp", "Giá trị tồn kho"), `PhieuNhapHangResource` (cột "Tổng tiền", trang xem), `EditPhieuNhapHang::mutateFormDataBeforeFill` (giá nhập vào biểu mẫu), `ChoDuyet::trang` (tổng tiền phiếu nhập).

Đã rà, không đổi: không tệp xuất nào chứa giá vốn (xuất hoa hồng, bảng công, sổ quỹ); xếp hạng cửa hàng, hàng bán chạy, so sánh cửa hàng chỉ có doanh thu; chuyển kho, kiểm kê vốn không hiện giá; "Nhập tồn đầu kỳ" và "Nhập từ tệp" chỉ hiện số người dùng tự gõ hoặc tự tải lên; công nợ nhà cung cấp đã khóa bằng quyền phiếu chi (Kế toán, Quản lý).

## Goals / Non-Goals

**Goals:** một quyền `Xem:GiaVon`; che ở phía máy chủ; cấp quyền duyệt đánh giá cho "Quản lý".

**Non-Goals:** không tạo vai trò mới; không đổi phạm vi đơn vị; không che công nợ nhà cung cấp; không cấp quyền duyệt bình luận (ND-07).

## Decisions

- **Tên quyền `Xem:GiaVon`** theo quy ước `HanhDong:ChuThe`, khai ở `custom_permissions`, kiểm bằng `$user->can()`. Không thêm lớp mới.
- **Vai trò:** thêm vào `RoleSeeder::KE_TOAN`; "Quản lý" đã gồm `KE_TOAN`. Kho mã chỉ có một vai trò "Quản lý" dùng chung cho vùng, chuỗi và cửa hàng nên quản lý cửa hàng cũng thấy giá vốn.
- **Phiếu "của chính mình"** là `nguoi_tao_id` trùng người xem. Một hàm `PhieuNhapHangResource::xemGia($phieu)` dùng cho danh sách, trang xem, trang sửa.
- **Sửa nháp của người khác:** vẫn được (không mất quyền cũ) nhưng ô giá để trống, bắt buộc gõ lại và khác 0 trước khi lưu hoặc gửi duyệt. Đã cân nhắc chặn sửa trong `PhieuNhapHangPolicy`, bỏ vì làm thủ kho mất việc đang làm được.
- **Chờ duyệt:** người thiếu quyền nhận `tong_tien` là null ngay trong truy vấn `ChoDuyet`.
- **Tổng quan:** thiếu quyền thì không chạy truy vấn giá vốn; `BaoCaoBanHang::giaTriTon` không tính giá vốn. Nhãn quyền `View:TongQuan` bỏ "(gồm lãi gộp)".
- **Đánh giá:** không vai trò mẫu nào đang duyệt bình luận và không có vai trò quản lý nội dung, nên cấp cho "Quản lý". `DanhGiaPolicy` giữ điều kiện đơn vị gốc.

Giao diện chỉ ẩn bớt số đã có, không thêm màn hình hay thao tác nên không cần khảo sát bố cục; không gọi kỹ năng thiết kế.

## Risks / Trade-offs

- [Quản lý chỉ phân công ở chuỗi hoặc cửa hàng vẫn không duyệt được đánh giá, vì điều kiện đơn vị gốc] → chủ phân công "Quản lý" tại đơn vị gốc cho người duyệt; muốn nới phạm vi thì quyết riêng.
- [Vai trò chủ tự tạo mất chỗ thấy giá vốn] → chủ tích `Xem:GiaVon` trong trang vai trò.
- [Công nợ nhà cung cấp vẫn cho biết tổng tiền nhập] → chỉ người có quyền phiếu chi thấy.

Quay lui: hoàn tác mã; quyền thừa trong cơ sở dữ liệu không gây hại.

## Phê duyệt

Phiên điều phối duyệt ngày 28/12/2026 (chủ cho điều phối tự quyết), thêm: ô giá để trống phải gõ lại, không nhận 0 hay trống; chấp nhận quản lý cửa hàng thấy giá vốn và duyệt đánh giá chỉ ở đơn vị gốc, chủ xem lại sau.
