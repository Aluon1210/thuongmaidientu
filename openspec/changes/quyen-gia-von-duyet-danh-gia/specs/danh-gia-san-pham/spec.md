# Đặc tả

## ADDED Requirements

### Requirement: Quản lý duyệt được đánh giá
Vai trò mẫu "Quản lý" MUST có quyền xem, duyệt, từ chối và trả lời đánh giá sản phẩm, MUST NOT được cấp mặc định quyền xóa. Quyền chỉ có tác dụng khi đang làm ở đơn vị gốc.

#### Scenario: Quản lý ở đơn vị gốc
- **WHEN** người có vai trò "Quản lý", đang làm ở đơn vị gốc, duyệt một đánh giá đang chờ
- **THEN** đánh giá chuyển sang đã duyệt

#### Scenario: Quản lý ở cửa hàng
- **WHEN** người có vai trò "Quản lý" đang làm ở một cửa hàng mở thẳng trang đánh giá
- **THEN** bị từ chối

#### Scenario: Thủ kho
- **WHEN** người có vai trò "Thủ kho" mở trang đánh giá
- **THEN** bị từ chối
