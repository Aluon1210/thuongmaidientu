## MODIFIED Requirements

### Requirement: Một cửa hàng giao cả đơn

Đơn MUST được gán cho cửa hàng đang hoạt động và đang nhận đơn trực tuyến, gần khu vực giao nhất, cách dưới bán kính giao trong Cài đặt, có đủ số lượng của mọi món trong giỏ.

#### Scenario: Cửa hàng gần nhất thiếu một món

- **WHEN** cửa hàng gần nhất thiếu một món nhưng cửa hàng xa hơn đủ mọi món
- **THEN** đơn được gán cho cửa hàng xa hơn

#### Scenario: Không cửa hàng nào đủ

- **WHEN** không cửa hàng nào trong bán kính giao có đủ mọi món
- **THEN** không tạo đơn và trang chỉ ra món không đủ
