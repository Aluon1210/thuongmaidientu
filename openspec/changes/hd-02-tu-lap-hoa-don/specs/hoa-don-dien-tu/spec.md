## ADDED Requirements

### Requirement: Mỗi đơn bán một hóa đơn điện tử
Hệ thống MUST lập đúng một hóa đơn cho mỗi đơn bán hoàn thành và gửi sau khi giao dịch bán xong. Đơn trả MUST NOT sinh hóa đơn mới. Lỗi gửi MUST NOT làm hỏng việc bán.

#### Scenario: Đường truyền hỏng
- **WHEN** thu ngân thu tiền trong lúc đường truyền hỏng
- **THEN** đơn vẫn hoàn thành, hóa đơn ở trạng thái lỗi kèm nội dung lỗi

#### Scenario: Gửi lại nhiều lần
- **WHEN** hóa đơn được gửi lại ba lần
- **THEN** chỉ có một hóa đơn với một số

#### Scenario: Hai mức thuế
- **WHEN** đơn có hàng thuế 8% và 10%
- **THEN** dữ liệu gửi giữ thuế suất của từng dòng

#### Scenario: Gửi nốt cuối ngày
- **WHEN** lịch cuối ngày chạy và còn hóa đơn chưa gửi được
- **THEN** các hóa đơn đó được gửi lại

### Requirement: Thông tin người mua
Hộp thu tiền MUST cho nhập tên, mã số thuế, địa chỉ, email, không bắt buộc. Mã số thuế hoặc email sai dạng MUST bị từ chối trước khi thu tiền.

#### Scenario: Nhập sai
- **WHEN** thu ngân nhập mã số thuế sai dạng rồi bấm "Thu tiền"
- **THEN** chưa thu tiền, ô sai được báo lỗi

### Requirement: Danh sách hóa đơn chưa gửi được
Người có quyền `XuLy:HoaDon` MUST thấy hóa đơn chưa gửi được của các đơn vị trong phạm vi và gửi lại được; người khác MUST NOT mở được.

#### Scenario: Ngoài phạm vi
- **WHEN** quản lý chuỗi B mở danh sách
- **THEN** không thấy hóa đơn của cửa hàng chuỗi A

### Requirement: Mã tra cứu trên hóa đơn giấy
Hóa đơn giấy MUST in số và mã tra cứu khi đã gửi được, ngược lại in "Hóa đơn điện tử đang gửi".

#### Scenario: Chưa gửi được
- **WHEN** in hóa đơn của đơn chưa gửi được
- **THEN** không có mã nào, chỉ có dòng đang gửi

### Requirement: Sửa người mua của hóa đơn bị từ chối
Người có quyền `XuLy:HoaDon` MUST sửa được tên, mã số thuế, địa chỉ, email của hóa đơn đang lỗi trong phạm vi đơn vị, theo cùng quy tắc kiểm tra như lúc thu tiền; lưu xong hóa đơn MUST vào hàng đợi gửi lại và MUST có nhật ký ghi người sửa, thời điểm, giá trị cũ và mới. Hóa đơn đã phát hành, kể cả đã phát hành ở bên truyền mà chưa nhận được câu trả lời, MUST NOT sửa được.

#### Scenario: Sửa rồi gửi lại
- **WHEN** kế toán sửa mã số thuế của hóa đơn bị từ chối rồi lưu
- **THEN** hóa đơn được gửi lại với thông tin mới, chỉ ra một hóa đơn, có nhật ký

#### Scenario: Mã số thuế sai dạng
- **WHEN** kế toán nhập mã số thuế sai dạng
- **THEN** không lưu, ô sai được báo lỗi

#### Scenario: Thiếu quyền hoặc ngoài phạm vi
- **WHEN** người không có quyền hoặc ở chuỗi khác gửi yêu cầu sửa
- **THEN** máy chủ từ chối

#### Scenario: Đã phát hành
- **WHEN** yêu cầu sửa một hóa đơn đã phát hành
- **THEN** máy chủ từ chối, dữ liệu không đổi
