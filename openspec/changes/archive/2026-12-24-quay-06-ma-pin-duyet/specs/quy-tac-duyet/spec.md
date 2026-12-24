## ADDED Requirements

### Requirement: Duyệt tại máy bằng mã PIN
Người có quyền duyệt MUST tự đặt được mã PIN, chỉ lưu dạng băm, sau khi nhập lại mật khẩu. Duyệt tại máy MUST đòi đúng PIN của người có quyền duyệt tại cửa hàng đó, và MUST khóa tạm khi nhập sai nhiều lần.

#### Scenario: Sai hoặc chưa đặt PIN
- **WHEN** nhập sai PIN, hoặc người duyệt chưa đặt PIN
- **THEN** cùng một câu báo lỗi, không có gì được duyệt

#### Scenario: Sai nhiều lần
- **WHEN** một thu ngân nhập sai PIN của một người duyệt 5 lần trong 15 phút
- **THEN** cặp đó bị khóa tạm, kể cả khi sau đó nhập đúng; thu ngân khác không bị ảnh hưởng

#### Scenario: Không được duyệt
- **WHEN** người được chọn đã nghỉ, không có quyền duyệt ở cửa hàng đó, hoặc là người lập mà không phải chủ
- **THEN** bị từ chối
