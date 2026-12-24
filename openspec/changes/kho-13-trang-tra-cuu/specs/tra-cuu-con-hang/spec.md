## ADDED Requirements

### Requirement: Trang tra cứu cho mọi nhân viên

Mọi nhân viên MUST mở được trang tra cứu, tìm bằng mã hoặc tên và thấy cửa hàng còn hàng, không kèm giá vốn hay doanh thu.

#### Scenario: Một mặt hàng khớp

- **WHEN** quét đúng mã vạch
- **THEN** trang hiện ngay các cửa hàng còn hàng kèm địa chỉ, điện thoại, số còn

#### Scenario: Nhiều mặt hàng khớp

- **WHEN** gõ tên khớp nhiều mặt hàng
- **THEN** trang cho chọn một mặt hàng

#### Scenario: Không có kết quả

- **WHEN** mã lạ, mặt hàng ngừng bán hoặc không nơi nào còn
- **THEN** trang nói rõ trường hợp nào
