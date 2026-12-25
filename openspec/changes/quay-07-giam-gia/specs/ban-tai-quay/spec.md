## ADDED Requirements

### Requirement: Giảm giá trên đơn tại quầy
Thu tiền MUST nhận giảm giá cả đơn theo % nguyên hoặc số tiền, từ 0 đến tiền hàng; máy chủ MUST tự tính tổng sau giảm và dùng nó cho đơn, thanh toán và tiền thối. Giảm vượt ngưỡng cấu hình MUST có lý do và MUST báo người có quyền duyệt của cửa hàng, trừ người bán, không có ai thì báo chủ.

#### Scenario: Đúng ngưỡng
- **WHEN** giảm đúng bằng ngưỡng 10% mà không ghi lý do
- **THEN** đơn được lưu và không có chuông

#### Scenario: Hơn ngưỡng một đồng
- **WHEN** giảm hơn 10% một đồng
- **THEN** không có lý do thì bị từ chối; có lý do thì đơn lưu và quản lý nhận một chuông

#### Scenario: Giảm ngoài khoảng
- **WHEN** giảm số âm hoặc hơn tiền hàng
- **THEN** bị từ chối và không ghi gì

#### Scenario: Gửi chuông lỗi
- **WHEN** gửi chuông thất bại
- **THEN** đơn vẫn được lưu
