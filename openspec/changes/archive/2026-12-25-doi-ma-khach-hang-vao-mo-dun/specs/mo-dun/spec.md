## ADDED Requirements

### Requirement: Quy tắc phân quyền đi cùng mô hình
Khi dời một mô hình có quy tắc phân quyền vào mô-đun, quy tắc đó MUST nằm ở `Policies` cùng mô-đun và vẫn được hệ thống áp dụng.

#### Scenario: Quản lý mở khách ngoài phạm vi
- **WHEN** quản lý một cửa hàng mở thẳng địa chỉ của khách chưa từng có đơn trong phạm vi của mình
- **THEN** không xem hay sửa được khách đó, như trước khi dời

#### Scenario: Người không có quyền xem khách
- **WHEN** thủ kho mở thẳng `/admin/khach-hang`
- **THEN** bị từ chối, không phải báo không tìm thấy trang
