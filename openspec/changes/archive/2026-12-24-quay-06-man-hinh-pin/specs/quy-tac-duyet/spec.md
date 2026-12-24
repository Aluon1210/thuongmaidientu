## ADDED Requirements

### Requirement: Người có quyền duyệt tự đặt mã PIN trong hồ sơ

Trang Hồ sơ MUST cho người có quyền duyệt đặt và đổi mã PIN của chính mình sau khi nhập mật khẩu đăng nhập và nhập PIN hai lần. Màn hình MUST NOT hiện lại PIN, MUST ẩn khối này với người không có quyền duyệt, và MUST xóa trắng các ô sau khi lưu hoặc báo lỗi.

#### Scenario: Đặt mã PIN

- **WHEN** quản lý nhập đúng mật khẩu và hai lần PIN giống nhau
- **THEN** PIN được lưu dạng băm và màn hình báo đã đặt mã PIN

#### Scenario: Nhập sai

- **WHEN** mật khẩu sai, PIN dễ đoán hoặc hai lần nhập không khớp
- **THEN** lỗi hiện ở ô tương ứng, PIN cũ giữ nguyên và các ô trống

#### Scenario: Không có quyền duyệt

- **WHEN** thu ngân mở trang Hồ sơ hoặc gọi thẳng thành phần đặt PIN
- **THEN** không thấy khối mã PIN và yêu cầu bị từ chối
