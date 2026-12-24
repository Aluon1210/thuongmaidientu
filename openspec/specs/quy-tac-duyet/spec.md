# quy-tac-duyet Specification

## Purpose

Quy tắc chung cho mọi việc cần người có thẩm quyền đồng ý: ai được duyệt, và ghi nhận việc duyệt phiếu kho.

## Requirements

### Requirement: Người duyệt có quyền và phạm vi bao trùm

Người duyệt MUST đang làm việc và có một phân công mà vai trò có quyền `Duyet:ChungTu`, tại đơn vị bao trùm đơn vị của việc cần duyệt. Phép kiểm MUST xét mọi phân công của người đó, không phụ thuộc đơn vị đang chọn. Chủ doanh nghiệp được duyệt mọi việc.

#### Scenario: Quản lý cấp trên duyệt

- **WHEN** quản lý Chuỗi A duyệt phiếu của cửa hàng A01
- **THEN** được duyệt

#### Scenario: Khác nhánh

- **WHEN** quản lý Chuỗi B duyệt phiếu của cửa hàng A01
- **THEN** bị từ chối

#### Scenario: Quyền ở nơi này, phạm vi ở nơi khác

- **Trước đó** một người là quản lý cửa hàng A01 và thu ngân cửa hàng A02
- **WHEN** người đó duyệt phiếu của A02
- **THEN** bị từ chối

### Requirement: Không tự duyệt phiếu kho

Người lập phiếu kho MUST NOT duyệt chính phiếu đó, trừ chủ doanh nghiệp.

#### Scenario: Quản lý tự duyệt

- **WHEN** quản lý lập phiếu nhập rồi bấm duyệt
- **THEN** bị từ chối, phiếu vẫn chờ duyệt

#### Scenario: Chủ tự duyệt

- **WHEN** chủ lập phiếu rồi tự duyệt
- **THEN** được duyệt

### Requirement: Duyệt phiếu lưu người duyệt và chỉ có hiệu lực một lần

Duyệt phiếu kho MUST chỉ nhận phiếu đang chờ duyệt, MUST lưu người duyệt, thời điểm duyệt và trạng thái mới trong cùng một giao dịch với việc kèm theo.

#### Scenario: Hai người cùng duyệt

- **WHEN** hai quản lý bấm duyệt cùng một phiếu cùng lúc
- **THEN** một người thành công, người kia được báo phiếu đã được xử lý, và việc kèm theo chỉ chạy một lần

#### Scenario: Việc kèm theo bị lỗi

- **WHEN** duyệt phiếu mà ghi kho bị từ chối
- **THEN** phiếu vẫn chờ duyệt, không có người duyệt

### Requirement: Danh sách phiếu chờ duyệt
Người có quyền duyệt MUST xem được trong một danh sách các phiếu nhập hàng, chuyển kho, kiểm kê đang chờ duyệt mà mình duyệt được trong phạm vi đơn vị đang làm việc. Danh sách MUST NOT chứa phiếu người đó không duyệt được hoặc không mở được, và MUST NOT có giá vốn.

#### Scenario: Trong phạm vi
- **WHEN** quản lý miền có phiếu của cửa hàng trong miền đang chờ
- **THEN** phiếu hiện trong danh sách và mở được

#### Scenario: Ngoài phạm vi, không có quyền hoặc phiếu của chính mình
- **WHEN** phiếu ở ngoài phạm vi, người xem không có quyền duyệt, hoặc là người lập (trừ chủ)
- **THEN** phiếu không hiện

### Requirement: Chuông báo phiếu chờ duyệt
Khi phiếu nhập hàng, chuyển kho hoặc kiểm kê chuyển sang chờ duyệt, hệ thống MUST báo cho người duyệt được phiếu đó, trừ người lập và người sửa cuối; không có ai thì báo chủ. Gửi chuông lỗi MUST NOT làm hỏng việc lưu phiếu.

#### Scenario: Gửi phiếu cần duyệt
- **WHEN** một phiếu chuyển sang chờ duyệt
- **THEN** người duyệt nhận chuông có liên kết mở phiếu

#### Scenario: Phiếu không cần duyệt
- **WHEN** phiếu nhập trong hạn mức được hoàn thành
- **THEN** không có chuông

### Requirement: Màn hình chờ duyệt
Trang quản trị MUST có một danh sách phiếu chờ duyệt cho người có quyền duyệt, kèm số đếm, và MUST mở được từng phiếu để duyệt. Người không có quyền duyệt MUST bị từ chối.

#### Scenario: Không có quyền duyệt
- **WHEN** nhân viên không có quyền duyệt mở trang
- **THEN** bị từ chối

### Requirement: Duyệt tại máy bằng mã PIN
Người có quyền duyệt MUST tự đặt được mã PIN, chỉ lưu dạng băm, sau khi nhập lại mật khẩu. Duyệt tại máy MUST đòi đúng PIN của người có quyền duyệt tại cửa hàng đó, và MUST khóa tạm khi nhập sai nhiều lần.

#### Scenario: Sai hoặc chưa đặt PIN
- **WHEN** nhập sai PIN, hoặc người duyệt chưa đặt PIN
- **THEN** cùng một câu báo lỗi, không có gì được duyệt

#### Scenario: Sai nhiều lần
- **WHEN** một thu ngân nhập sai PIN của một người duyệt 5 lần trong 15 phút
- **THEN** cặp đó bị khóa tạm, kể cả khi sau đó nhập đúng; thu ngân khác không bị ảnh hưởng

#### Scenario: Không được duyệt
- **WHEN** người được chọn đã nghỉ, không có quyền duyệt ở cửa hàng đó, hoặc là người lập mà không phải chủ
- **THEN** bị từ chối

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
