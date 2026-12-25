# Chấm công

## Purpose

Ghi giờ vào làm và tan làm của nhân viên, xem bảng công tháng, quản lý sửa giờ có lý do.

## Requirements

### Requirement: Vào làm và tan làm
Nhân viên còn hoạt động và có phân công ở cửa hàng đang làm MUST bấm được "Vào làm" để ghi giờ vào, và "Tan làm" để ghi giờ về cho lượt của chính mình. Giờ MUST lấy theo máy chủ. Mỗi người MUST chỉ có một lượt vào làm chưa tan, kể cả khi bấm từ hai máy cùng lúc.

#### Scenario: Vào rồi tan
- **WHEN** thu ngân A01 bấm "Vào làm" lúc 08:00 rồi bấm "Tan làm" lúc 17:00 (giờ Việt Nam)
- **THEN** có một lượt chấm của người đó ở Cửa hàng A01, vào 08:00, về 17:00, dài 9 giờ
- **Và** khối "Công việc của tôi" lại hiện nút "Vào làm"

#### Scenario: Vào làm hai lần
- **WHEN** người đang có lượt chưa tan bấm "Vào làm", kể cả từ máy khác hoặc ở cửa hàng khác
- **THEN** bị từ chối với thông báo nêu cửa hàng và giờ của lượt đang mở
- **Và** vẫn chỉ có một lượt chưa tan

#### Scenario: Không có phân công hoặc tài khoản bị khóa
- **WHEN** khách hàng, hoặc nhân viên đã bị khóa, gửi yêu cầu vào làm
- **THEN** bị từ chối và không ghi lượt chấm nào

#### Scenario: Tan làm khi chưa vào
- **WHEN** người không có lượt chưa tan gửi yêu cầu tan làm
- **THEN** bị từ chối với lời nhắc bấm "Vào làm" trước

### Requirement: Chấm công tách khỏi ca làm
Lượt chấm công MUST NOT mở hoặc đóng ca làm, và mở hoặc đóng ca làm MUST NOT tạo hoặc kết thúc lượt chấm công.

#### Scenario: Mở ca không chấm công
- **WHEN** thu ngân mở ca mà chưa bấm "Vào làm"
- **THEN** bảng công không có lượt mới

### Requirement: Bảng công tháng
Nhân viên MUST xem được bảng công tháng của chính mình, gồm từng lượt (ngày, cửa hàng, giờ vào, giờ về, số giờ) và tổng số giờ, tổng số ngày có công. Quản lý MUST xem được bảng công của nhân viên có phân công trong đơn vị mình phụ trách. Chủ doanh nghiệp xem được tất cả. Lượt chưa tan MUST hiện "Chưa tan" và không tính vào tổng giờ.

#### Scenario: Nhân viên đổi mã người trên đường dẫn
- **WHEN** thu ngân A01 mở bảng công và đổi mã nhân viên trên đường dẫn sang người khác
- **THEN** vẫn chỉ thấy công của chính mình

#### Scenario: Quản lý ngoài phạm vi
- **WHEN** quản lý Cửa hàng A01 mở bảng công của nhân viên chỉ làm ở Cửa hàng B02
- **THEN** bị từ chối

#### Scenario: Tháng chưa có công
- **WHEN** nhân viên mở bảng công của tháng chưa chấm lần nào
- **THEN** thấy dòng "Tháng này chưa có lượt chấm công."

### Requirement: Quản lý sửa giờ có lý do
Người có quyền sửa chấm công trong phạm vi đơn vị MUST sửa được giờ vào và giờ về của một lượt, bắt buộc nhập lý do. Giờ về MUST sau giờ vào, giờ MUST NOT ở tương lai, và lượt đã sửa MUST NOT chồng lên lượt khác của cùng người. Mỗi lần sửa MUST lưu người sửa, lý do, giá trị cũ và giá trị mới. Không ai, kể cả quản lý và chủ, được tự sửa giờ của mình.

#### Scenario: Quên tan làm
- **WHEN** quản lý A01 điền giờ về 17:30 cho lượt chưa tan của thu ngân A01 kèm lý do "Quên bấm tan làm"
- **THEN** lượt có giờ về 17:30 và được tính vào tổng giờ
- **Và** nhật ký thao tác ghi người sửa, lý do, giờ cũ và giờ mới

#### Scenario: Thiếu lý do hoặc giờ sai
- **WHEN** quản lý lưu mà để trống lý do, hoặc nhập giờ về trước giờ vào
- **THEN** bị từ chối kèm thông báo tiếng Việt và lượt không đổi

#### Scenario: Sửa thành hai lượt chồng nhau
- **WHEN** quản lý sửa giờ về của lượt sáng muộn hơn giờ vào của lượt chiều cùng ngày
- **THEN** bị từ chối, thông báo nêu giờ của lượt bị chồng

#### Scenario: Nhân viên tự sửa
- **WHEN** thu ngân gửi yêu cầu sửa giờ của chính mình
- **THEN** bị từ chối
