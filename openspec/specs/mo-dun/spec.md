# mo-dun Specification

## Purpose

Quy định nơi đặt mã theo mô-đun và điều phải giữ nguyên khi dời mã vào mô-đun.

## Requirements

### Requirement: Mã nghiệp vụ nằm trong mô-đun của nó
Mã của mô-đun đã dời MUST nằm trong `app/Modules/<TenMoDun>`, và không để lại bản sao hay tên thay thế ở chỗ cũ.

#### Scenario: Thêm lớp cho thẻ quầy
- **WHEN** một thẻ QUAY cần lớp mới
- **THEN** lớp đó nằm trong `app/Modules/BanTaiQuay`

### Requirement: Dời mã không đổi hành vi
Việc dời mã vào mô-đun MUST giữ nguyên địa chỉ trang, quyền, dữ liệu và câu báo.

#### Scenario: Người có quyền mở trang quầy
- **WHEN** thu ngân mở `/admin/ban-hang`, `/admin/ca-lam` hoặc `/admin/tra-cuu-hoa-don`
- **THEN** trang mở như trước khi dời

#### Scenario: Người không có quyền
- **WHEN** người không có quyền mở thẳng một trong ba địa chỉ
- **THEN** bị từ chối như trước, không phải báo không tìm thấy trang

#### Scenario: Màn hình trong mô-đun
- **WHEN** một màn hình quản trị nằm trong thư mục mô-đun đã khai báo
- **THEN** trang quản trị tìm thấy nó trên cả Windows và Linux
