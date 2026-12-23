## ADDED Requirements

### Requirement: Khách tự hủy đơn chưa được xác nhận

Tài khoản đã đặt đơn trên trang web MUST hủy được đơn đó khi đơn còn `cho_xac_nhan`, không bắt buộc nêu lý do. Đơn MUST lưu người hủy, thời điểm, lý do "Khách tự hủy" (kèm lý do khách chọn nếu có); lần thanh toán thu hộ thành `that_bai`; tồn kho không đổi. Người khác, kể cả người xem được đơn nhờ trùng số điện thoại, MUST NOT hủy được. Máy chủ MUST kiểm tra lại quyền và trạng thái trên dòng đơn đã khóa.

#### Scenario: Khách hủy đơn của mình

- **WHEN** khách hủy đơn đang chờ xác nhận mà không chọn lý do
- **THEN** đơn đã hủy, ghi "Khách tự hủy", tồn kho không đổi

#### Scenario: Cửa hàng đã xác nhận trước

- **WHEN** khách bấm hủy trên trang mở từ trước, sau khi cửa hàng đã xác nhận
- **THEN** đơn giữ trạng thái đang giao và khách được báo không hủy được nữa

#### Scenario: Hai bên bấm cùng lúc

- **WHEN** khách hủy và thu ngân xác nhận cùng một đơn cùng lúc
- **THEN** đúng một bên thành công, bên kia bị từ chối, tồn khớp sổ kho

#### Scenario: Đơn của người khác

- **WHEN** một tài khoản không đặt đơn gọi thao tác hủy
- **THEN** bị từ chối và đơn không đổi

### Requirement: Cửa hàng được báo khi khách hủy

Khách hủy đơn MUST tạo thông báo trong trang quản trị cho đúng nhóm người nhận thông báo đơn mới của cửa hàng đó. Lỗi khi tạo thông báo MUST NOT làm hỏng việc hủy.

#### Scenario: Khách hủy đơn của A02

- **WHEN** khách hủy đơn được gán cho A02
- **THEN** thu ngân hoặc quản lý A02 có thông báo "Khách hủy đơn" kèm mã đơn và liên kết mở đơn
