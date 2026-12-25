## REMOVED Requirements

### Requirement: Xác minh số điện thoại trước khi gộp đơn

**Reason**: Không dùng dịch vụ gửi tin nhắn; đổi sang khách nhắn mã tới số của công ty.
**Migration**: Thay bằng yêu cầu "Xác minh số bằng tin nhắn khách gửi tới công ty". Liên kết đã có vẫn giữ.

## ADDED Requirements

### Requirement: Xác minh số bằng tin nhắn khách gửi tới công ty

Tài khoản MUST chỉ được liên kết với khách hàng sau khi nhân viên có quyền xác nhận rằng mã 6 số của yêu cầu đã được nhắn từ chính số điện thoại đó tới số của công ty. Mã MUST hết hạn sau 24 giờ. Mỗi tài khoản MUST có tối đa một yêu cầu đang chờ, và việc lấy mã MUST bị giới hạn 1 lần mỗi phút, 5 lần mỗi ngày theo tài khoản và theo số.

#### Scenario: Được xác nhận

- **WHEN** nhân viên có quyền xác nhận đúng mã còn hạn
- **THEN** tài khoản liên kết với khách hàng của số đó, tạo mới nếu chưa có

#### Scenario: Đang chờ

- **WHEN** khách đã lấy mã nhưng chưa được xác nhận
- **THEN** trang hiện số công ty, mã và "đang chờ xác nhận"; khách chưa thấy đơn tại quầy của số đó

#### Scenario: Sai mã, hết hạn hoặc bị từ chối

- **WHEN** nhân viên nhập sai mã, mã đã quá 24 giờ, hoặc yêu cầu bị từ chối
- **THEN** không liên kết; khi hết hạn hoặc bị từ chối, khách được báo cách lấy mã mới

#### Scenario: Hai tài khoản cùng xin một số

- **WHEN** một trong hai yêu cầu được xác nhận
- **THEN** chỉ tài khoản có mã đó được liên kết, yêu cầu còn lại bị hủy

#### Scenario: Số đã thuộc tài khoản khác

- **WHEN** nhân viên xác nhận yêu cầu cho số đang liên kết với tài khoản khác
- **THEN** không liên kết và khách được hướng dẫn liên hệ cửa hàng

#### Scenario: Chưa nhập số công ty

- **WHEN** Cài đặt chưa có số điện thoại nhận tin xác minh
- **THEN** trang báo chưa mở xác minh số điện thoại và không sinh mã

### Requirement: Nhân viên xử lý yêu cầu xác minh số

Chỉ người có quyền xác minh số, đang làm ở đơn vị gốc, MUST xem và xử lý được yêu cầu. Người xử lý MUST NOT xử lý yêu cầu của chính tài khoản mình. Mỗi yêu cầu MUST chỉ được xử lý một lần và nhật ký MUST ghi người xử lý, không ghi mã.

#### Scenario: Không có quyền

- **WHEN** nhân viên không có quyền mở thẳng danh sách hoặc gọi thẳng thao tác xác nhận
- **THEN** bị từ chối và không có gì thay đổi

#### Scenario: Xác nhận hai lần

- **WHEN** yêu cầu đã xử lý được bấm xác nhận lần nữa
- **THEN** báo yêu cầu đã được xử lý và không đổi gì
