## ADDED Requirements

### Requirement: Mức tồn tối thiểu theo cửa hàng
Người có quyền chọn hàng MUST đặt được mức tồn tối thiểu (số nguyên từ 0) cho nhiều mặt hàng của một cửa hàng trong phạm vi trong một lần. Việc đặt MUST NOT đổi số lượng tồn hay giá vốn. Một dòng sai thì MUST NOT dòng nào được đổi.

#### Scenario: Đặt nhiều dòng
- **WHEN** quản lý A01 đặt mức cho hai mặt hàng A01 đã chọn
- **THEN** hai dòng có mức mới, số lượng và giá vốn giữ nguyên

#### Scenario: Mặt hàng chưa chọn hoặc số sai
- **WHEN** gửi kèm một mặt hàng A01 chưa chọn, hoặc một mức âm
- **THEN** bị từ chối, không dòng nào đổi

#### Scenario: Không có quyền hoặc ngoài phạm vi
- **WHEN** thủ kho đặt mức, hoặc quản lý A01 đặt cho B01
- **THEN** bị từ chối
