# Quản lý theo tỉnh

## Purpose

Cho phép quản lý theo tỉnh, xuyên qua các chuỗi: cửa hàng gắn với một tỉnh và người quản lý tỉnh chỉ thấy cửa hàng, nhân viên trong tỉnh.

## Requirements

### Requirement: Cửa hàng thuộc một tỉnh

Mỗi cửa hàng MUST gắn được với tối đa một đơn vị tỉnh, độc lập với vị trí trong chuỗi. Chỉ chủ doanh nghiệp được đặt hoặc đổi tỉnh của cửa hàng.

#### Scenario: Quản lý chuỗi sửa cửa hàng

- **WHEN** quản lý chuỗi sửa một cửa hàng của chuỗi mình
- **THEN** họ không đổi được tỉnh của cửa hàng

#### Scenario: Xóa tỉnh còn cửa hàng

- **WHEN** chủ xóa một tỉnh còn cửa hàng gắn vào
- **THEN** hệ thống không cho xóa

### Requirement: Phạm vi của quản lý tỉnh

Người đang làm tại đơn vị tỉnh MUST thấy đơn vị tỉnh đó và mọi cửa hàng gắn với tỉnh, thuộc mọi chuỗi, và MUST NOT thấy hay mở thẳng cửa hàng ngoài tỉnh. Phạm vi của người làm ở đơn vị khác MUST giữ nguyên.

#### Scenario: Cửa hàng hai chuỗi trong một tỉnh

- **WHEN** tỉnh Hà Nội có một cửa hàng của chuỗi A và một của chuỗi B
- **THEN** quản lý tỉnh Hà Nội thấy cả hai và nhân viên của cả hai

#### Scenario: Mở thẳng cửa hàng tỉnh khác

- **WHEN** quản lý tỉnh mở đường dẫn của cửa hàng tỉnh khác
- **THEN** hệ thống từ chối

### Requirement: Quản lý tỉnh quản lý người ở cửa hàng

Cửa hàng trong tỉnh MUST được coi là đơn vị cấp dưới của quản lý tỉnh khi phân công vai trò. Quản lý tỉnh MUST NOT tạo, chuyển hay xóa cửa hàng.

#### Scenario: Bổ nhiệm quản lý cửa hàng

- **WHEN** quản lý tỉnh gán vai trò "Quản lý" tại một cửa hàng trong tỉnh
- **THEN** hệ thống cho phép

#### Scenario: Bổ nhiệm người ngang cấp

- **WHEN** quản lý tỉnh gán vai trò "Quản lý" tại chính đơn vị tỉnh
- **THEN** hệ thống từ chối
