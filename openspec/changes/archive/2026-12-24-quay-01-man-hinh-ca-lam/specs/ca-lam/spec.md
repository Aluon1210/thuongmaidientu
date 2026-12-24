## ADDED Requirements

### Requirement: Màn hình mở và đóng ca
Trang quản trị MUST cho người được bán hàng mở ca với tiền đầu ca tại cửa hàng đang làm, và đóng ca của mình sau khi được hỏi lại. Ca mở ở cửa hàng khác MUST hiện tên cửa hàng, giờ mở và đóng được. Đơn vị không phải cửa hàng MUST NOT có chỗ mở ca. Người không có quyền MUST bị từ chối.

#### Scenario: Mở rồi đóng ca
- **WHEN** thu ngân gõ tiền đầu ca, mở ca, rồi bấm đóng và xác nhận
- **THEN** ca có giờ mở, tiền đầu ca và giờ đóng

#### Scenario: Ca ở cửa hàng khác
- **WHEN** đang có ca mở ở cửa hàng A01 mà chuyển sang làm ở A02
- **THEN** trang nói ca đang mở ở A01 và cho đóng
