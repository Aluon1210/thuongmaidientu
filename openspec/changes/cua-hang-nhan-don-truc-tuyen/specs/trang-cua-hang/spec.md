## MODIFIED Requirements

### Requirement: Tồn kho và khoảng cách theo cửa hàng

Trang MUST tính còn hàng từ tồn kho lớn hơn 0 tại cửa hàng đang hoạt động và đang nhận đơn trực tuyến, và chọn cửa hàng còn hàng gần khu vực giao nhất theo tọa độ. Kho không được tính là nơi còn hàng.

#### Scenario: Còn hàng gần khách

- **WHEN** cửa hàng còn hàng gần nhất cách khu vực giao dưới bán kính giao trong Cài đặt
- **THEN** trang hiện tên cửa hàng, số km và cho thêm vào giỏ

#### Scenario: Hết hàng

- **WHEN** không cửa hàng nào còn hàng
- **THEN** trang báo tạm hết hàng và không cho thêm vào giỏ

#### Scenario: Cửa hàng chưa nhập tọa độ

- **WHEN** chỉ cửa hàng chưa có tọa độ còn hàng
- **THEN** trang hiện tên cửa hàng, không hiện số km và không cho thêm vào giỏ
