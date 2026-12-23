# Hồ sơ nhân viên

## Purpose

Quy định mã nhân viên và thông tin CCCD của nhân viên: cách cấp mã, ai được xem và nhân viên tự xem hồ sơ của mình.

## Requirements

### Requirement: Mã nhân viên không trùng

Mỗi nhân viên MUST có một mã nhân viên khi được tạo hoặc sửa trên màn hình Nhân viên. Hai tài khoản MUST NOT có cùng mã nhân viên. Tài khoản khách tự đăng ký trên trang web không có mã nhân viên. Khi tạo nhân viên, màn hình MUST điền sẵn mã kế tiếp dạng `NV` + 4 chữ số; người tạo sửa được mã này.

#### Scenario: Tạo nhân viên với mã điền sẵn

- **WHEN** quản lý mở màn hình tạo nhân viên
- **THEN** ô mã nhân viên đã có sẵn mã kế tiếp dạng `NV` + 4 chữ số

#### Scenario: Mã nhân viên trùng

- **WHEN** quản lý lưu nhân viên với mã đã thuộc một nhân viên khác
- **THEN** hệ thống không lưu và báo mã nhân viên đã được dùng

#### Scenario: Thiếu mã nhân viên

- **WHEN** quản lý xóa trống ô mã nhân viên rồi lưu
- **THEN** hệ thống không lưu và báo phải nhập mã nhân viên

#### Scenario: Khách tự đăng ký

- **WHEN** khách tạo tài khoản trên trang web
- **THEN** tài khoản được lưu mà không có mã nhân viên

### Requirement: Số CCCD của nhân viên

Hồ sơ nhân viên MAY có số CCCD, ngày cấp và nơi cấp. Số CCCD MUST gồm đúng 12 chữ số. Ngày cấp MUST NOT ở tương lai. Số CCCD MUST được mã hóa khi lưu vào cơ sở dữ liệu.

#### Scenario: Nhập số CCCD hợp lệ

- **WHEN** quản lý nhập số CCCD 12 chữ số, ngày cấp đã qua và nơi cấp rồi lưu
- **THEN** hệ thống lưu ba thông tin đó và cột số CCCD trong cơ sở dữ liệu không chứa số gốc

#### Scenario: Số CCCD sai định dạng

- **WHEN** quản lý nhập số CCCD có 9 chữ số hoặc có chữ cái
- **THEN** hệ thống không lưu và báo số CCCD phải gồm 12 chữ số

#### Scenario: Ngày cấp ở tương lai

- **WHEN** quản lý nhập ngày cấp sau ngày hôm nay
- **THEN** hệ thống không lưu và báo ngày cấp không hợp lệ

### Requirement: Giới hạn người xem CCCD

Thông tin CCCD MUST chỉ hiện trong biểu mẫu sửa nhân viên, cho người sửa được nhân viên đó, và trên trang hồ sơ cá nhân của chính nhân viên. Danh sách nhân viên MUST NOT hiện CCCD. Nhật ký thay đổi MUST NOT ghi CCCD.

#### Scenario: Kế toán xem nhân viên

- **WHEN** người chỉ có quyền xem nhân viên mở danh sách nhân viên
- **THEN** danh sách không có thông tin CCCD và người đó không mở được biểu mẫu sửa

#### Scenario: Sửa CCCD không vào nhật ký

- **WHEN** quản lý sửa số CCCD và mã nhân viên của một nhân viên
- **THEN** nhật ký thay đổi ghi mã nhân viên mới nhưng không ghi số CCCD

### Requirement: Nhân viên tự xem hồ sơ

Nhân viên MUST xem được mã nhân viên và thông tin CCCD của chính mình trên trang hồ sơ cá nhân. Nhân viên MUST NOT tự sửa các thông tin này.

#### Scenario: Nhân viên mở trang hồ sơ cá nhân

- **WHEN** nhân viên có mã `NV0005` mở trang hồ sơ cá nhân
- **THEN** trang hiện mã `NV0005` và CCCD của người đó ở dạng chỉ đọc, không có ô sửa

### Requirement: Cấp mã cho nhân viên đang có

Khi áp dụng thay đổi, mỗi tài khoản đang có ít nhất một phân công MUST được cấp mã `NV` + số thứ tự tài khoản đủ 4 chữ số. Tài khoản không có phân công MUST giữ trống mã.

#### Scenario: Nhân viên cũ được cấp mã

- **WHEN** tệp thay đổi cơ sở dữ liệu chạy trên dữ liệu có tài khoản số 7 đang có phân công
- **THEN** tài khoản đó có mã `NV0007`
