# ban-tai-quay Specification

## Purpose

Quy định việc màn hình bán lấy mặt hàng, giá và số còn từ máy chủ cho cửa hàng đang làm việc.

## Requirements

### Requirement: Lấy hàng và giá tại quầy từ máy chủ
Người được bán MUST tìm được mặt hàng còn kinh doanh mà cửa hàng đang làm việc đã chọn bán, theo mã vạch, mã hàng hoặc tên, với giá và số còn hiện tại. Kết quả MUST NOT có giá vốn, và giá do trình duyệt gửi MUST NOT được dùng.

#### Scenario: Mã lạ
- **WHEN** quét mã không khớp mặt hàng nào bán được ở cửa hàng
- **THEN** có câu báo rõ, giỏ giữ nguyên

#### Scenario: Đọc lại giỏ
- **WHEN** giá đổi hoặc số còn ít hơn số trong giỏ
- **THEN** giỏ hiện giá mới và báo dòng vượt số còn

#### Scenario: Không được bán
- **WHEN** người không có quyền bán hoặc không làm ở cửa hàng đó
- **THEN** bị từ chối
