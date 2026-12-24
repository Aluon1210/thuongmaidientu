# tra-cuu-con-hang Specification

## Purpose

Quy định việc nhân viên tra cửa hàng nào, ở mọi chuỗi, còn một mặt hàng để chỉ khách đến, mà không lộ giá vốn hay doanh thu.

## Requirements

### Requirement: Nhân viên tra được nơi còn hàng ở mọi chuỗi

Nhân viên đang hoạt động MUST xem được cửa hàng đang hoạt động còn một mặt hàng, ở mọi chuỗi, gần nhất trước. Kết quả MUST chỉ gồm tên, địa chỉ, điện thoại, số còn, khoảng cách; MUST NOT có giá vốn, giá trị tồn hay doanh thu. Khách hàng và nhân viên đã khóa MUST bị từ chối.

#### Scenario: Khác chuỗi

- **WHEN** nhân viên chuỗi A tra một mặt hàng chỉ cửa hàng chuỗi B còn
- **THEN** thấy cửa hàng chuỗi B kèm số còn

#### Scenario: Không phải nhân viên

- **WHEN** tài khoản khách hoặc nhân viên đã khóa tra cứu
- **THEN** bị từ chối

### Requirement: Câu trả lời rõ khi không có kết quả

Mã lạ, mặt hàng ngừng bán hoặc không nơi nào còn MUST cho kết quả phân biệt được.

#### Scenario: Mã lạ

- **WHEN** quét một mã không có trong danh mục
- **THEN** danh sách mặt hàng rỗng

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
