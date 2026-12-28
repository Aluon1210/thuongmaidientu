# Đặc tả

## Purpose

Quy định ai được thấy giá vốn, giá trị tồn theo giá vốn, lãi gộp và giá nhập trên trang quản trị, và máy chủ che các số này với người không được thấy.

## ADDED Requirements

### Requirement: Quyền xem giá vốn
Hệ thống MUST có quyền `Xem:GiaVon` chủ gán được cho vai trò. Vai trò mẫu "Kế toán" và "Quản lý" MUST có quyền này; "Thủ kho" và "Thu ngân" MUST NOT có. Chạy lại dữ liệu vai trò MUST NOT gỡ quyền nào đã cấp.

#### Scenario: Vai trò mẫu sau khi chạy dữ liệu vai trò
- **WHEN** chạy `RoleSeeder`
- **THEN** "Kế toán" và "Quản lý" có `Xem:GiaVon`, "Thủ kho" và "Thu ngân" không có

### Requirement: Sổ kho che giá vốn
Người không có `Xem:GiaVon` MUST NOT nhận được giá vốn trên trang Sổ kho; các cột khác giữ nguyên.

#### Scenario: Thủ kho mở Sổ kho
- **WHEN** người có vai trò "Thủ kho" mở Sổ kho có dòng giá vốn 123.456đ
- **THEN** trang không có cột "Giá vốn" và không có số 123.456

#### Scenario: Kế toán mở Sổ kho
- **WHEN** người có vai trò "Kế toán" mở cùng trang
- **THEN** thấy cột "Giá vốn" với 123.456đ

### Requirement: Bảng tổng quan che lãi gộp và giá trị tồn theo giá vốn
Người xem bảng tổng quan mà không có `Xem:GiaVon` MUST NOT nhận được lãi gộp và giá trị tồn theo giá vốn. Doanh thu và giá trị tồn theo giá bán vẫn hiện theo quyền xem tổng quan.

#### Scenario: Vai trò có tổng quan nhưng không có giá vốn
- **WHEN** người có `View:TongQuan` nhưng không có `Xem:GiaVon` mở bảng tổng quan
- **THEN** không có ô "Lãi gộp", ô tồn kho chỉ có giá trị theo giá bán

### Requirement: Phiếu nhập của người khác che giá
Người không có `Xem:GiaVon` MUST NOT nhận được giá nhập, tiền hàng, thuế và tổng tiền của phiếu nhập do người khác lập, ở danh sách, trang xem, trang sửa và danh sách chờ duyệt. Trên phiếu do chính mình lập, người đó MUST thấy đủ.

#### Scenario: Danh sách có phiếu của mình và của người khác
- **WHEN** thủ kho mở danh sách phiếu nhập
- **THEN** phiếu của mình hiện tổng tiền, phiếu của người khác hiện "—"

#### Scenario: Mở thẳng phiếu của người khác
- **WHEN** thủ kho mở thẳng địa chỉ trang xem một phiếu do người khác lập
- **THEN** thấy mặt hàng và số lượng, không thấy giá nhập, tiền hàng, thuế, tổng tiền

#### Scenario: Sửa bản nháp của người khác
- **WHEN** thủ kho mở trang sửa một bản nháp do người khác lập
- **THEN** ô giá để trống; để trống hoặc gõ 0 thì không lưu và không gửi duyệt được, phải gõ lại theo hóa đơn nhà cung cấp

#### Scenario: Ngoài phạm vi đơn vị
- **WHEN** người có `Xem:GiaVon` mở phiếu của đơn vị ngoài phạm vi
- **THEN** bị từ chối như trước
