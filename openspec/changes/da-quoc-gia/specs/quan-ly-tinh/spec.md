## MODIFIED Requirements

### Requirement: Cửa hàng thuộc một tỉnh

Mỗi cửa hàng MUST gắn được với tối đa một đơn vị tỉnh, độc lập với vị trí trong chuỗi. Chỉ chủ doanh nghiệp được đặt hoặc đổi tỉnh của cửa hàng. Mỗi tỉnh MUST thuộc một nước, và cửa hàng MUST chỉ gắn được với tỉnh cùng nước.

#### Scenario: Quản lý chuỗi sửa cửa hàng

- **WHEN** quản lý chuỗi sửa một cửa hàng của chuỗi mình
- **THEN** họ không đổi được tỉnh của cửa hàng

#### Scenario: Xóa tỉnh còn cửa hàng

- **WHEN** chủ xóa một tỉnh còn cửa hàng gắn vào
- **THEN** hệ thống không cho xóa

#### Scenario: Gắn cửa hàng Lào vào tỉnh Việt Nam

- **WHEN** chủ gửi lên máy chủ cửa hàng ở Lào gắn với tỉnh Hà Nội
- **THEN** hệ thống báo tỉnh không cùng nước và không lưu

#### Scenario: Ô chọn tỉnh

- **WHEN** chủ sửa một cửa hàng ở Lào
- **THEN** ô "Tỉnh" chỉ có các tỉnh của Lào
