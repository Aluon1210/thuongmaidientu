# ho-so-don-vi Specification

## Purpose

Quy tắc khi sửa hồ sơ một đơn vị trong cơ cấu tổ chức: ai lưu được và ai được đổi đơn vị cha.

## Requirements

### Requirement: Giữ đơn vị cha khi người sửa không được đổi

Người không phải chủ doanh nghiệp, khi sửa chính đơn vị mình đang làm hoặc đang làm ở đơn vị tỉnh, MUST lưu được hồ sơ đơn vị dù đơn vị cha nằm ngoài phạm vi của họ. Đơn vị cha MUST giữ nguyên và ô "Thuộc đơn vị" MUST chỉ đọc.

#### Scenario: Quản lý cửa hàng lưu cửa hàng mình

- **WHEN** quản lý cửa hàng đổi số điện thoại của cửa hàng mình rồi bấm Lưu
- **THEN** số điện thoại mới được lưu, không có lỗi ở ô "Thuộc đơn vị"
- **Và** đơn vị cha không đổi

#### Scenario: Gửi thẳng đơn vị cha khác lên máy chủ

- **WHEN** người đó gửi lên máy chủ một đơn vị cha khác với đơn vị cha hiện có
- **THEN** đơn vị cha trong cơ sở dữ liệu không đổi

#### Scenario: Mở cửa hàng khác

- **WHEN** quản lý cửa hàng mở thẳng trang sửa một cửa hàng ngoài phạm vi
- **THEN** hệ thống báo không tìm thấy
