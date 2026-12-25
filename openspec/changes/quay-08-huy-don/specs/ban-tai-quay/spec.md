## ADDED Requirements

### Requirement: Hủy đơn tại quầy trong ca
Người mở ca MUST hủy được cả đơn tại quầy đã hoàn thành của ca đang mở, có lý do; hệ thống MUST trả tồn theo giá vốn đã xuất, ghi khoản tiền âm bằng số đã thu vào ca, xóa hạn bảo hành và báo người duyệt, trong một giao dịch cho phần ghi.

#### Scenario: Hủy đơn vừa bán
- **WHEN** hủy với lý do khi ca còn mở
- **THEN** tồn, tiền trong ca, doanh thu và lãi gộp trở về như trước khi bán

#### Scenario: Ca đã đóng
- **WHEN** hủy đơn của ca đã đóng
- **THEN** bị từ chối và câu báo chỉ sang trả hàng

#### Scenario: Không hợp lệ
- **WHEN** thiếu lý do, đơn đã hủy, đơn trực tuyến, đơn cửa hàng khác, ca của người khác hoặc không có quyền bán
- **THEN** bị từ chối và không ghi gì
