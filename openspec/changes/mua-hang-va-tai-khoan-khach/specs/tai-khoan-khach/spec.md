# Thay đổi đặc tả

## Purpose

Quy định cách khách đăng ký, đăng nhập, sửa thông tin cá nhân, xác minh số điện thoại và xem lịch sử đơn hàng.

## ADDED Requirements

### Requirement: Đăng ký và đăng nhập bằng tiếng Việt

Trang đăng ký, đăng nhập và các thông báo lỗi MUST bằng tiếng Việt. Đăng ký MUST yêu cầu số điện thoại (10 chữ số, bắt đầu bằng 0) và địa chỉ nhận hàng. Đăng nhập hoặc đăng ký xong MUST quay lại trang khách đang cần, mặc định là `/`.

#### Scenario: Sai mật khẩu

- **WHEN** khách nhập sai mật khẩu
- **THEN** trang báo lỗi bằng tiếng Việt và giữ lại email đã nhập

#### Scenario: Đăng ký

- **WHEN** khách đăng ký bằng họ tên, email chưa dùng, số điện thoại, địa chỉ và mật khẩu hợp lệ
- **THEN** tài khoản được tạo kèm số và địa chỉ, không có phân công nên không vào được `/admin`

#### Scenario: Thiếu số điện thoại hoặc địa chỉ

- **WHEN** khách đăng ký mà bỏ trống hoặc nhập sai số điện thoại, hoặc bỏ trống địa chỉ
- **THEN** tài khoản không được tạo và trang báo lỗi ở từng ô

#### Scenario: Số tự khai chưa xác minh

- **WHEN** khách khai số điện thoại của một khách đã mua tại quầy
- **THEN** họ không thấy đơn tại quầy của số đó cho đến khi xác minh bằng mã

### Requirement: Thông tin cá nhân

Khách MUST sửa được họ tên, email, số điện thoại nhận hàng và địa chỉ của mình; đổi email thì phải nhập đúng mật khẩu hiện tại và xác nhận lại email mới. Giỏ hàng MUST điền sẵn số và địa chỉ này vào phần người nhận.

#### Scenario: Đổi họ tên

- **WHEN** khách sửa họ tên và lưu
- **THEN** họ tên mới hiện ở trang tài khoản

#### Scenario: Đổi email mà không biết mật khẩu

- **WHEN** người đang dùng phiên của khách đổi email nhưng để trống hoặc nhập sai mật khẩu hiện tại
- **THEN** email cũ giữ nguyên và ô mật khẩu báo lỗi

#### Scenario: Chưa đăng nhập

- **WHEN** người chưa đăng nhập mở `/tai-khoan`
- **THEN** họ được đưa tới trang đăng nhập

### Requirement: Xác minh số điện thoại trước khi gộp đơn

Tài khoản MUST chỉ được liên kết với khách hàng sau khi nhập đúng mã 6 số gửi tới số điện thoại đó. Mã MUST hết hạn sau 5 phút, bị hủy sau 5 lần sai, và việc gửi mã MUST bị giới hạn theo tài khoản và theo số.

#### Scenario: Nhập đúng mã

- **WHEN** khách nhập đúng mã còn hạn
- **THEN** tài khoản liên kết với khách hàng của số đó, tạo mới nếu chưa có

#### Scenario: Nhập sai hoặc hết hạn

- **WHEN** khách nhập sai mã hoặc mã đã hết hạn
- **THEN** không liên kết và khách được báo cách gửi lại

#### Scenario: Số đã thuộc tài khoản khác

- **WHEN** khách nhập đúng mã của số đang liên kết với tài khoản khác
- **THEN** không liên kết và khách được hướng dẫn liên hệ cửa hàng

#### Scenario: Chưa có dịch vụ tin nhắn

- **WHEN** máy chủ chưa cấu hình cách gửi tin nhắn
- **THEN** trang báo chưa mở xác minh số điện thoại và không sinh mã

### Requirement: Lịch sử đơn hàng chỉ của chính mình

Lịch sử MUST gồm đơn do chính tài khoản đặt và, khi đã xác minh số điện thoại, mọi đơn của khách hàng đó ở mọi cửa hàng. MUST NOT hiện giá vốn hay thông tin nhân viên. Thông tin người nhận chỉ hiện với đơn do chính tài khoản đặt.

#### Scenario: Chưa xác minh số

- **WHEN** khách chưa xác minh số mở lịch sử
- **THEN** khách chỉ thấy đơn mình đặt trên trang web và lời mời xác minh số

#### Scenario: Đã xác minh số có đơn tại quầy

- **WHEN** khách xác minh đúng số đã mua tại quầy
- **THEN** đơn tại quầy hiện cùng đơn trên trang web, kèm cửa hàng, từng món và hạn bảo hành

#### Scenario: Mở đơn của người khác

- **WHEN** khách mở đường dẫn của đơn không thuộc mình
- **THEN** trang trả lỗi không tìm thấy

#### Scenario: Chưa có đơn

- **WHEN** khách chưa có đơn nào
- **THEN** trang báo chưa có đơn và có nút về trang sản phẩm
