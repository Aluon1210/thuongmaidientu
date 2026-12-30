## RENAMED Requirements

- FROM: `### Requirement: Một giá bán chung`
- TO: `### Requirement: Giá bán theo nước`

## MODIFIED Requirements

### Requirement: Giá bán theo nước

Mỗi biến thể MUST có tối đa một giá bán ở mỗi nước, tính bằng tiền tệ của nước đó, không có phần lẻ. Trong một nước, mọi chuỗi và cửa hàng MUST dùng cùng giá đó. Hệ thống MUST NOT lưu giá riêng theo chuỗi hay cửa hàng. Biến thể chưa có giá ở một nước MUST NOT bán được ở nước đó. Chỉ chủ doanh nghiệp MUST đặt giá ở nước khác Việt Nam và sửa giá đã có. Người được tạo sản phẩm MUST vẫn đặt được giá Việt Nam cho biến thể mới, như quy tắc đang có.

#### Scenario: Cùng giá ở hai cửa hàng

- **Trước đó** biến thể có giá 150.000 ₫ ở Việt Nam
- **WHEN** cửa hàng A01 và cửa hàng B01, cùng ở Việt Nam, đọc giá biến thể đó
- **THEN** cả hai nhận 150.000 ₫

#### Scenario: Giá khác nhau giữa hai nước

- **Trước đó** biến thể có giá 150.000 ₫ ở Việt Nam và 125.000 ₭ ở Lào
- **WHEN** cửa hàng ở Lào đọc giá biến thể đó
- **THEN** nhận 125.000 ₭

#### Scenario: Chưa có giá ở Lào

- **WHEN** thu ngân ở Lào quét một biến thể chưa có giá ở Lào
- **THEN** màn hình báo mặt hàng chưa có giá ở Lào và không thêm vào đơn

#### Scenario: Thủ kho tạo sản phẩm

- **WHEN** thủ kho tạo sản phẩm và gửi kèm giá Lào
- **THEN** giá Việt Nam được lưu, giá Lào bị bỏ qua

#### Scenario: Giá cũ sau khi nâng cấp

- **Trước đó** biến thể đang có giá 150.000 đồng
- **WHEN** hệ thống được nâng cấp
- **THEN** biến thể có giá 150.000 ₫ ở Việt Nam và chưa có giá ở Lào
