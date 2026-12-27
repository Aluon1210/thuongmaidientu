## Purpose

Giúp khách xem điểm và tiến độ hạng trong tài khoản, nhận biết khi cần xác minh số điện thoại.

## ADDED Requirements

### Requirement: Luôn tìm thấy thông tin thành viên

Khu vực tài khoản MUST có mục Thành viên và điểm cùng thẻ tóm tắt, kể cả khi chưa có lịch sử.

#### Scenario: Chưa liên kết khách
- **WHEN** người đăng nhập chưa có khách liên kết mở trang tài khoản
- **THEN** thẻ báo chưa xác minh số, không hiện số dư hoặc hạng của bất kỳ số điện thoại tự khai nào
- **Và** có liên kết tới biểu mẫu xác minh

#### Scenario: Sổ điểm rỗng
- **WHEN** khách đã liên kết và không có dòng điểm
- **THEN** trang hiện 0 điểm và thông báo chưa có lịch sử

### Requirement: Điểm và lịch sử chính xác

Số dư MUST bằng tổng sổ điểm của khách liên kết. Lịch sử MUST phân trang và phân biệt cộng, trừ bằng dấu cùng nhãn.

#### Scenario: Có cộng và trừ
- **WHEN** sổ có +50, -20, -10
- **THEN** số dư là 20 và lịch sử hiển thị đủ ba lần, mới nhất trước

#### Scenario: Không suy ra điểm từ đơn
- **WHEN** khách có đơn hoàn thành nhưng sổ điểm rỗng
- **THEN** vẫn hiển thị 0 điểm, không tạo điểm mới và không hứa điểm dùng được khi thanh toán

### Requirement: Hạng và tiến độ theo kỳ

Hệ thống MUST tính hạng từ chi tiêu ròng 12 tháng gần nhất theo cấu hình hiện có, không lưu hạng hoặc số dư mới.

#### Scenario: Đơn hết kỳ
- **WHEN** đơn mua duy nhất vượt ngưỡng Vàng nhưng đã hoàn thành cách đây 13 tháng
- **THEN** đơn không còn được tính vào chi tiêu xét hạng

#### Scenario: Có trả hàng
- **WHEN** khách có đơn hoàn thành 10 triệu và đơn trả hoàn thành âm 2 triệu trong kỳ
- **THEN** chi tiêu xét hạng là 8 triệu và phần hoàn tiền không bị trừ hai lần

### Requirement: Chỉ xem dữ liệu của mình

Trang MUST lấy khách từ liên kết của người đăng nhập ở mỗi yêu cầu, kể cả yêu cầu cập nhật giao diện.

#### Scenario: Sửa yêu cầu
- **WHEN** người dùng chèn mã khách khác vào địa chỉ hoặc dữ liệu gửi lên
- **THEN** không trả sổ điểm, chi tiêu hoặc hạng của khách đó

#### Scenario: Lỗi đọc dữ liệu
- **WHEN** không đọc được sổ điểm
- **THEN** trang báo chưa tải được và cho thử lại, không hiển thị số dư 0 thay cho lỗi
