# Thay đổi đặc tả

## ADDED Requirements

### Requirement: Chỉ hoàn tiền thu hộ đã vào ca
Hệ thống MUST NOT cho trả hàng và hoàn tiền mặt đơn web trả khi nhận khi khoản thu hộ của đơn chưa được nhận vào ca nào. Câu từ chối MUST nói rõ phải nhận tiền thu hộ vào ca trước. Đơn trả hết mà số hoàn bằng 0 không bị chặn.

#### Scenario: Người giao chưa nộp tiền
- **Trước đó** đơn thu hộ đã giao xong, người giao không có ca mở và chưa ai nhận khoản thu hộ vào ca
- **WHEN** thu ngân xem trước hoặc bấm trả hàng
- **THEN** bị từ chối với câu hướng dẫn nhận tiền thu hộ vào ca
- **Và** không có đơn trả, tồn và tiền trong ca không đổi

#### Scenario: Đã nhận tiền thu hộ vào ca
- **Trước đó** khoản thu hộ đã vào ca, do người giao đang mở ca lúc giao hoặc thu ngân đã nhận
- **WHEN** thu ngân trả hàng
- **THEN** trả được, ca ghi khoản tiền mặt âm như trước

### Requirement: Hủy khoản hoàn tiền mặt phải có lý do
Hệ thống MUST từ chối ở máy chủ việc hủy khoản hoàn tiền mặt khi lý do để trống, chỉ có khoảng trắng hoặc dài hơn 255 ký tự. Lý do hợp lệ MUST được lưu vào nhật ký hoạt động cùng người hủy và khoản bị hủy. Mỗi khoản chỉ hủy được một lần.

#### Scenario: Thiếu lý do
- **WHEN** người duyệt hủy khoản mà không nhập lý do
- **THEN** bị từ chối, khoản giữ nguyên trạng thái và không ghi nhật ký

#### Scenario: Có lý do
- **WHEN** người duyệt hủy khoản với lý do hợp lệ
- **THEN** khoản thành đã hủy, nhật ký có đúng lý do đó

#### Scenario: Bấm hủy hai lần
- **WHEN** gửi yêu cầu hủy lần thứ hai cho khoản đã hủy
- **THEN** bị từ chối, nhật ký chỉ có một bản ghi hủy
