## Purpose

Nhận, kiểm tra và hiện số điện thoại của khách, nhân viên và đơn vị theo nước, để số Lào dùng được mà số Việt Nam vẫn chạy như trước.

## ADDED Requirements

### Requirement: Nhận số theo nước của nơi nhập

Ô số điện thoại MUST nhận số theo nước của nơi nhập: nước của đơn vị đang làm ở trang quản trị, nước khách đang chọn ở trang bán hàng. Người nhập MUST gõ được số trong nước (ví dụ `020 5555 1234` ở Lào, `0912 345 678` ở Việt Nam) hoặc số có đầu số quốc tế (`+856`, `+84`). Khoảng trắng, dấu chấm, gạch nối và ngoặc MUST được bỏ qua.

#### Scenario: Khách ở Lào đăng ký

- **WHEN** khách đang chọn Lào nhập `020 5555 1234`
- **THEN** số được nhận là số Lào +856 20 5555 1234

#### Scenario: Nhập số có đầu số nước khác

- **WHEN** thu ngân ở Việt Nam nhập `+856 20 5555 1234`
- **THEN** số được nhận là số Lào

#### Scenario: Số Việt Nam như trước

- **WHEN** khách ở Việt Nam nhập `0912.345.678` hoặc `+84912345678`
- **THEN** số được nhận là 0912345678 như hiện nay

### Requirement: Từ chối số sai dạng

Số không đúng dạng của nước được xác định MUST bị từ chối kèm câu báo nêu dạng đúng của nước đó. Biểu mẫu MUST giữ lại các ô khác người dùng đã nhập.

#### Scenario: Số Lào thiếu chữ số

- **WHEN** khách đang chọn Lào nhập `020 555 123`
- **THEN** hệ thống báo số điện thoại Lào phải có dạng 020 xxxx xxxx và không lưu

#### Scenario: Số trống

- **WHEN** biểu mẫu bắt buộc số điện thoại và người dùng để trống
- **THEN** hệ thống báo cần nhập số điện thoại

### Requirement: Số của hai nước không lẫn nhau

Hai số giống nhau phần chữ số nhưng khác nước MUST được coi là hai số khác nhau khi kiểm tra trùng và khi tìm khách. Số đã lưu của Việt Nam MUST giữ nguyên.

#### Scenario: Tìm khách theo số Lào

- **Trước đó** có khách số +856 20 5555 1234
- **WHEN** thu ngân ở Lào tìm `5555 1234`
- **THEN** thấy khách đó

#### Scenario: Khách cũ ở Việt Nam

- **Trước đó** khách đã lưu số 0912345678
- **WHEN** hệ thống được nâng cấp
- **THEN** khách vẫn đăng nhập, tích điểm và được tìm bằng số đó như trước

### Requirement: Hiện số theo dạng trong nước

Màn hình, hóa đơn và thư MUST hiện số theo dạng quen dùng của nước của số: số trong nước của người xem hiện không kèm đầu số, số nước khác hiện kèm đầu số quốc tế.

#### Scenario: Nhân viên Việt Nam xem khách Lào

- **WHEN** nhân viên ở Việt Nam mở hồ sơ khách số Lào
- **THEN** số hiện là +856 20 5555 1234
