## ADDED Requirements

### Requirement: Giảm giá lớn phải được duyệt trước khi thu tiền
Giảm giá vượt mức phần trăm hoặc mức tiền ở Cài đặt MUST NOT thành đơn khi chưa có lượt duyệt khớp thu ngân, cửa hàng, giỏ, tiền hàng và số tiền giảm. Trong lúc chờ MUST NOT thu tiền hay trừ tồn. Một lượt duyệt MUST chỉ dùng cho một đơn. Chủ bán thì không phải chờ.

#### Scenario: Dưới ngưỡng
- **WHEN** giảm không quá 20% và không quá 500.000đ
- **THEN** thu tiền được ngay, không cần lý do

#### Scenario: Gửi rồi được duyệt
- **WHEN** thu ngân gửi yêu cầu kèm lý do và quản lý bao trùm cửa hàng bấm Duyệt
- **THEN** màn hình bán tự báo đã duyệt, đơn ghi người duyệt và lý do

#### Scenario: Bị từ chối hoặc đã đổi giỏ
- **WHEN** quản lý từ chối, hoặc giỏ, giá, số giảm khác lúc gửi
- **THEN** không thu tiền được cho tới khi bỏ giảm giá hoặc gửi lại

### Requirement: Ai được duyệt
Người gửi MUST NOT tự duyệt, trừ chủ. Người không có quyền duyệt hoặc ở ngoài phạm vi cửa hàng MUST bị từ chối. Yêu cầu đã xử lý MUST NOT xử lý lại. Gửi, duyệt, từ chối MUST ghi nhật ký người làm, lúc và lý do.

#### Scenario: Quản lý chuỗi khác
- **WHEN** quản lý ngoài phạm vi mở trang duyệt hoặc gọi thẳng việc duyệt
- **THEN** không thấy yêu cầu và không duyệt được

### Requirement: Phiếu nộp về công ty lớn phải được duyệt
Phiếu nộp trên mức ở Cài đặt MUST chờ duyệt và MUST NOT trừ quỹ cho đến khi được duyệt khi ca còn mở. Sổ quỹ MUST hiện phiếu chờ duyệt và phiếu bị từ chối đúng trạng thái.

#### Scenario: Trên và dưới ngưỡng
- **WHEN** lập phiếu nộp 10.000.000đ rồi phiếu 10.000.001đ
- **THEN** phiếu đầu trừ quỹ ngay, phiếu sau chờ duyệt
