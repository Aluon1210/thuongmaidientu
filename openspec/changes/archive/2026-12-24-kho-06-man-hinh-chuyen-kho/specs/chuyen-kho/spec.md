## ADDED Requirements

### Requirement: Màn hình chuyển kho

Người có quyền MUST lập, gửi, duyệt, từ chối, nhận và hủy được phiếu chuyển kho trên trang quản trị, mỗi nút chỉ hiện với người được phép ở trạng thái phù hợp, và màn hình MUST NOT hiện giá vốn.

#### Scenario: Đi hết vòng đời

- **WHEN** người lập gửi, người duyệt duyệt, người ở nơi nhận bấm Nhận
- **THEN** tồn nơi gửi giảm khi duyệt, tồn nơi nhận tăng khi nhận

#### Scenario: Thiếu tồn

- **WHEN** duyệt phiếu có số lượng lớn hơn tồn nơi gửi
- **THEN** màn hình báo mặt hàng thiếu và phiếu vẫn chờ duyệt

#### Scenario: Phiếu đã đổi

- **WHEN** người duyệt bấm trên màn hình cũ
- **THEN** được báo xem lại phiếu, không có gì bị ghi
