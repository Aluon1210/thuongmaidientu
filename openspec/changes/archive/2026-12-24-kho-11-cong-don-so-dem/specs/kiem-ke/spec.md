## ADDED Requirements

### Requirement: Ghi số đếm không làm mất số của người khác

Cộng dồn số đếm MUST cộng vào số đang lưu kể cả khi nhiều người cùng cộng. Ghi số tổng kèm số người dùng đang thấy MUST bị từ chối toàn bộ nếu số đang lưu đã khác.

#### Scenario: Hai người cùng quét một mặt hàng

- **WHEN** hai người cùng cộng 1 vào một mặt hàng
- **THEN** số đếm tăng 2

#### Scenario: Màn hình đã cũ

- **WHEN** ghi số tổng với số đang thấy khác số đang lưu
- **THEN** bị từ chối, không dòng nào được ghi
