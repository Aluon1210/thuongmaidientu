## ADDED Requirements

### Requirement: Trang chọn hàng cho cửa hàng

Trang quản trị MUST cho người có quyền chọn hàng xem danh mục chung, biết mặt hàng nào cửa hàng đã có, và đưa nhiều mặt hàng vào một cửa hàng trong phạm vi sau khi xác nhận. Trang MUST NOT cho tạo hay sửa sản phẩm.

#### Scenario: Chọn và đưa vào

- **WHEN** quản lý A01 đánh dấu hai mặt hàng chưa có rồi xác nhận
- **THEN** A01 có hai dòng tồn số lượng 0, bảng ghi "Đã chọn" và không đánh dấu lại được

#### Scenario: Không có quyền

- **WHEN** thủ kho mở thẳng đường dẫn trang
- **THEN** bị từ chối

#### Scenario: Cửa hàng ngoài phạm vi

- **WHEN** quản lý A01 gửi yêu cầu cho B01
- **THEN** bị từ chối, không dòng nào được tạo

#### Scenario: Không có cửa hàng

- **WHEN** chưa chọn cửa hàng
- **THEN** bảng trống và nhắc chọn cửa hàng
