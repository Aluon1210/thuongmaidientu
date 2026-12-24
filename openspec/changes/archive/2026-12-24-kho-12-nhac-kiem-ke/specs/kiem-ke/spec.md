## ADDED Requirements

### Requirement: Nhắc kiểm kê mỗi nửa tháng

Hệ thống MUST nhắc người lập phiếu ở cửa hàng chưa kiểm kê vào giữa tháng và cuối tháng, và MUST NOT nhắc cửa hàng đã gửi phiếu trong kỳ.

#### Scenario: Cửa hàng đã làm

- **WHEN** cửa hàng có phiếu chờ duyệt hoặc hoàn thành lập trong kỳ
- **THEN** không ai ở cửa hàng đó bị nhắc

#### Scenario: Cửa hàng chưa làm

- **WHEN** đến ngày nhắc mà cửa hàng chỉ có phiếu đang đếm hoặc chưa có phiếu
- **THEN** người được lập phiếu tại cửa hàng nhận chuông

### Requirement: Cấp trên thấy cửa hàng chưa kiểm kê

Người xem được phiếu kiểm kê MUST thấy trên trang Tổng quan các cửa hàng chưa kiểm kê trong phạm vi của mình.

#### Scenario: Phạm vi

- **WHEN** quản lý một cửa hàng mở trang Tổng quan
- **THEN** không thấy cửa hàng ngoài phạm vi
