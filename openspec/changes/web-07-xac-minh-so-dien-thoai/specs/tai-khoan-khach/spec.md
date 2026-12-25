## REMOVED Requirements

### Requirement: Xác minh số điện thoại trước khi gộp đơn

**Reason**: Không dùng dịch vụ gửi tin nhắn; mã gửi qua email.
**Migration**: Thay bằng yêu cầu "Xác minh số bằng mã gửi qua email và hóa đơn". Liên kết đã có vẫn giữ.

## ADDED Requirements

### Requirement: Xác minh số bằng mã gửi qua email và hóa đơn

Tài khoản MUST chỉ được liên kết với khách hàng sau khi nhập đúng mã 6 số do hệ thống gửi tới email của tài khoản. Khi số đã có hồ sơ khách, tài khoản MUST có thêm một trong các căn cứ: hồ sơ có email do nhân viên ghi đúng email đó, mọi đơn của số đó do chính tài khoản đặt, hoặc mã một đơn tại quầy đã hoàn thành của đúng số đó. Mã MUST hết hạn sau 5 phút và bị hủy sau 5 lần sai. Việc lấy mã MUST bị giới hạn 1 lần mỗi phút, 5 lần mỗi ngày theo tài khoản và theo số, tính cả lần nhập sai hóa đơn.

#### Scenario: Số chưa có hồ sơ

- **WHEN** khách gõ số chưa có hồ sơ và nhập đúng mã trong email
- **THEN** tài khoản liên kết với khách hàng mới của số đó

#### Scenario: Số đã mua tại quầy

- **WHEN** khách nhập đúng mã hóa đơn tại quầy của số đó và đúng mã trong email
- **THEN** tài khoản liên kết với khách hàng đó và thấy đơn tại quầy

#### Scenario: Thiếu hoặc sai hóa đơn

- **WHEN** số cần hóa đơn mà khách để trống, nhập mã đơn của số khác hoặc mã đơn đặt trên trang web
- **THEN** không gửi mã, không liên kết và khách được báo cần hóa đơn nào

#### Scenario: Gắn trước rồi bỏ số

- **WHEN** tài khoản từng gắn một số chưa có hồ sơ, đổi sang số khác, rồi gắn lại số cũ sau khi số đó có đơn tại quầy
- **THEN** vẫn cần mã hóa đơn, tài khoản không thấy đơn đó

#### Scenario: Nhập sai hoặc hết hạn mã

- **WHEN** khách nhập sai mã hoặc mã đã hết hạn
- **THEN** không liên kết và khách được báo cách lấy mã mới

#### Scenario: Số thuộc tài khoản khác

- **WHEN** khách xác minh số đang liên kết với tài khoản khác
- **THEN** không liên kết và khách được hướng dẫn liên hệ cửa hàng

#### Scenario: Không gửi được email

- **WHEN** máy chủ thư báo lỗi
- **THEN** mã bị hủy và khách được báo thử lại sau
