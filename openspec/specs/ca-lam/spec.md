# ca-lam Specification

## Purpose

Quy định việc mở ca, đóng ca tại quầy và điều kiện phải có ca đang mở mới được bán.

## Requirements

### Requirement: Mở và đóng ca
Người có quyền bán MUST mở được ca với tiền đầu ca (số nguyên từ 0) tại cửa hàng đang làm việc, và đóng ca của chính mình để lưu giờ đóng. Mỗi người MUST chỉ có một ca đang mở.

#### Scenario: Mở rồi đóng
- **WHEN** thu ngân A01 mở ca với tiền đầu ca rồi đóng
- **THEN** ca lưu cửa hàng, người, tiền đầu ca, giờ mở, giờ đóng; mở được ca mới

#### Scenario: Mở hai ca
- **WHEN** người đang có ca mở lại mở ca, kể cả từ máy khác hay cửa hàng khác
- **THEN** bị từ chối, vẫn một ca đang mở

#### Scenario: Cửa hàng không được phân công hoặc không có quyền
- **WHEN** người không có phân công ở cửa hàng, hoặc vai trò không được bán, mở ca ở đó
- **THEN** bị từ chối

### Requirement: Chỉ bán khi đã mở ca
Việc bán tại quầy MUST bị chặn khi người bán chưa mở ca, hoặc ca đang mở thuộc cửa hàng khác.

#### Scenario: Chưa mở ca
- **WHEN** người chưa mở ca yêu cầu bán
- **THEN** bị từ chối với lời nhắc mở ca

### Requirement: Màn hình mở và đóng ca
Trang quản trị MUST cho người được bán hàng mở ca với tiền đầu ca tại cửa hàng đang làm, và đóng ca của mình sau khi được hỏi lại. Ca mở ở cửa hàng khác MUST hiện tên cửa hàng, giờ mở và đóng được. Đơn vị không phải cửa hàng MUST NOT có chỗ mở ca. Người không có quyền MUST bị từ chối.

#### Scenario: Mở rồi đóng ca
- **WHEN** thu ngân gõ tiền đầu ca, mở ca, rồi bấm đóng và xác nhận
- **THEN** ca có giờ mở, tiền đầu ca và giờ đóng

#### Scenario: Ca ở cửa hàng khác
- **WHEN** đang có ca mở ở cửa hàng A01 mà chuyển sang làm ở A02
- **THEN** trang nói ca đang mở ở A01 và cho đóng

### Requirement: Đếm két khi đóng ca
Đóng ca MUST nhận số tiền đếm được (số nguyên từ 0) và lưu số tiền dự kiến bằng tiền đầu ca cộng mọi khoản tiền mặt và thu hộ đã gắn ca. Ca không có số đếm MUST hiện "chưa đếm", không coi là 0.

#### Scenario: Thiếu tiền
- **WHEN** đầu ca 1.000.000đ, thu tiền mặt 3.000.000đ, đếm được 3.950.000đ
- **THEN** ca lưu dự kiến 4.000.000đ, hiện thiếu 50.000đ và chờ xác nhận

### Requirement: Quản lý xác nhận ca
Người duyệt được theo quy tắc duyệt chung MUST xác nhận được ca đã đóng trong phạm vi của mình, mỗi ca một lần. Người của ca MUST NOT tự xác nhận, trừ chủ. Danh sách MUST NOT hiện ca ngoài phạm vi.

#### Scenario: Quản lý cửa hàng khác
- **WHEN** quản lý cửa hàng khác mở danh sách hoặc yêu cầu xác nhận ca
- **THEN** không thấy ca và bị từ chối

#### Scenario: Xác nhận hai lần
- **WHEN** hai quản lý xác nhận cùng một ca cùng lúc
- **THEN** một người được, người kia bị báo ca đã xác nhận
