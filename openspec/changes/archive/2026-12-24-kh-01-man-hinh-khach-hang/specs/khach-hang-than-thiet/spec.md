## ADDED Requirements

### Requirement: Màn hình khách hàng

Người có quyền xem khách hàng MUST tìm được khách theo số điện thoại và xem thông tin, điểm, lịch sử mua, bảo hành trong phạm vi của mình. Từ khóa MUST NOT lên địa chỉ trang. Trang MUST NOT hiện giá vốn, MUST NOT cho tạo khách hay xóa hàng loạt.

#### Scenario: Khách ngoài phạm vi

- **WHEN** quản lý mở thẳng trang xem hoặc sửa khách không có đơn trong phạm vi
- **THEN** trang báo không tìm thấy

#### Scenario: Đơn nơi khác

- **WHEN** khách có đơn hoàn thành ở cửa hàng ngoài phạm vi và người xem có quyền tra cứu hóa đơn
- **THEN** đơn đó hiện món và bảo hành, tiền và trạng thái là dấu gạch

#### Scenario: Xóa khách đã có đơn

- **WHEN** chủ xóa một khách đã có đơn
- **THEN** khách còn nguyên và hiện lý do
