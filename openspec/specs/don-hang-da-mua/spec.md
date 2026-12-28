# Đơn hàng đã mua

## Purpose

Quy định cách khách đã đăng nhập xem, lọc và mở lại các đơn đã đặt trong phần tài khoản trên trang web.

## Requirements

### Requirement: Lọc đơn đã mua

Danh sách đơn MUST lọc được theo tab trạng thái và khoảng ngày, mặc định 12 tháng gần nhất theo giờ Việt Nam, và MUST NOT hiện đơn mà khách không được xem.

#### Scenario: Chọn tab

- **WHEN** khách bấm "Đang giao"
- **THEN** chỉ còn đơn đang giao của khách

#### Scenario: Nhập khoảng ngày ngược

- **WHEN** ngày bắt đầu sau ngày kết thúc
- **THEN** trang báo lỗi cạnh ô ngày và không đổi danh sách

#### Scenario: Không có đơn khớp

- **WHEN** bộ lọc không còn đơn nào
- **THEN** trang nói không có đơn trong khoảng này

### Requirement: Nhận ra đơn từ thẻ

Mỗi thẻ đơn MUST hiện mã đơn, trạng thái bằng chữ, ảnh hoặc biểu tượng, tên món đầu tiên, số món còn lại, tổng tiền và lối vào chi tiết.

#### Scenario: Đơn nhiều món

- **WHEN** đơn có ba loại hàng
- **THEN** thẻ hiện món đầu tiên và "và 2 món khác"

### Requirement: Cột tài khoản

Các trang tài khoản MUST có điều hướng chung gồm đơn đã mua, thông tin cá nhân và đăng xuất, đánh dấu mục đang xem.

#### Scenario: Chưa có điểm

- **WHEN** khách chưa có ghi nhận điểm nào
- **THEN** cột tài khoản không hiện dòng điểm

### Requirement: Đơn đã trả hiện ở trang khách
Trang đơn hàng của khách MUST cho biết đơn đã trả một phần hay toàn bộ, số lượng đã trả từng món và số tiền hoàn.

#### Scenario: Trả một phần
- **WHEN** khách mở đơn web đã trả một trong hai món
- **THEN** danh sách và trang chi tiết ghi "Đã trả một phần", món đã trả ghi số lượng đã trả
