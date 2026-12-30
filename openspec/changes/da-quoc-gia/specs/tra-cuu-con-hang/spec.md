## MODIFIED Requirements

### Requirement: Nhân viên tra được nơi còn hàng ở mọi chuỗi

Nhân viên đang hoạt động MUST xem được cửa hàng đang hoạt động còn một mặt hàng, ở mọi chuỗi trong cùng nước với đơn vị đang làm, gần nhất trước. Kết quả MUST chỉ gồm tên, địa chỉ, điện thoại, số còn, khoảng cách; MUST NOT có giá vốn, giá trị tồn hay doanh thu. Kết quả MUST NOT có cửa hàng ở nước khác. Khách hàng và nhân viên đã khóa MUST bị từ chối.

#### Scenario: Khác chuỗi

- **WHEN** nhân viên chuỗi A tra một mặt hàng chỉ cửa hàng chuỗi B còn
- **THEN** thấy cửa hàng chuỗi B kèm số còn

#### Scenario: Không phải nhân viên

- **WHEN** tài khoản khách hoặc nhân viên đã khóa tra cứu
- **THEN** bị từ chối

#### Scenario: Chỉ cửa hàng nước khác còn hàng

- **WHEN** nhân viên ở Việt Nam tra một mặt hàng chỉ cửa hàng ở Lào còn
- **THEN** màn hình báo không cửa hàng nào còn hàng, không hiện cửa hàng ở Lào
