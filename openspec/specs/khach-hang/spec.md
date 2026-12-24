# khach-hang Specification

## Purpose

Quy định ai xem, sửa được thông tin khách hàng và khi nào khách không xóa được.

## Requirements

### Requirement: Xem khách trong phạm vi
Chủ MUST xem được mọi khách. Người có quyền khác MUST chỉ thấy, mở và sửa khách đã có đơn trong phạm vi đơn vị đang làm, và MUST NOT biết được khách ngoài phạm vi có tồn tại.

#### Scenario: Mở thẳng khách ngoài phạm vi
- **WHEN** quản lý mở một khách chưa từng mua trong phạm vi
- **THEN** bị từ chối

#### Scenario: Đơn ở cửa hàng khác
- **WHEN** quản lý có quyền tra cứu hóa đơn xem một khách của mình cũng mua ở nơi khác
- **THEN** thấy đơn nơi khác nhưng không thấy tiền

### Requirement: Giữ lịch sử khách
Khách đã có đơn hoặc có dòng sổ điểm MUST NOT xóa được, kể cả bởi chủ, và được báo lý do bằng câu dễ hiểu. Mọi lần sửa hoặc xóa khách MUST ghi nhật ký người làm, thời điểm và giá trị cũ, mới.

#### Scenario: Xóa khách đã mua
- **WHEN** chủ xóa khách đã có đơn
- **THEN** khách còn nguyên và có câu báo lý do

#### Scenario: Đổi số của khách có tài khoản web
- **WHEN** nhân viên đổi số điện thoại của khách đã gắn tài khoản
- **THEN** bị từ chối
