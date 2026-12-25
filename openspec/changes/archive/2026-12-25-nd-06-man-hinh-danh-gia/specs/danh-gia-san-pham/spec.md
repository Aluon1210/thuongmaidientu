## ADDED Requirements

### Requirement: Biểu mẫu gửi đánh giá ở trang sản phẩm
Trang sản phẩm MUST có biểu mẫu chọn 1–5 sao và viết nội dung; khách vãng lai nhập thêm họ tên và email, khách có tài khoản thì không. Biểu mẫu MUST ghi rõ tên sẽ hiện trên trang web còn email thì không, và MUST dùng được bằng bàn phím và ở màn hình rộng 375 điểm ảnh.

#### Scenario: Gửi thành công
- **WHEN** khách gửi đánh giá hợp lệ
- **THEN** trang báo "Đã nhận đánh giá, chờ duyệt." và đánh giá chưa hiện

#### Scenario: Nhập thiếu
- **WHEN** khách gửi mà chưa chọn sao hoặc email sai dạng
- **THEN** lỗi hiện ở đúng ô và nội dung đã nhập còn nguyên

#### Scenario: Sản phẩm chưa có đánh giá
- **WHEN** khách mở sản phẩm chưa có đánh giá nào
- **THEN** trang nói chưa có đánh giá và khách vẫn gửi được

### Requirement: Màn hình duyệt đánh giá
Trang quản trị MUST liệt kê đánh giá theo trạng thái và cho duyệt, từ chối, trả lời theo quyền ở đơn vị gốc. Khi người khác vừa xử lý cùng đánh giá, màn hình MUST báo rõ thay vì im lặng.

#### Scenario: Duyệt rồi trả lời
- **WHEN** người duyệt duyệt một đánh giá rồi trả lời
- **THEN** đánh giá và câu trả lời hiện ở trang sản phẩm, nút trả lời không còn

#### Scenario: Người khác vừa xử lý
- **WHEN** hai người mở cùng danh sách và người thứ hai duyệt đánh giá đã được duyệt
- **THEN** người thứ hai thấy câu báo nội dung đã được xử lý

#### Scenario: Mở thẳng địa chỉ khi không có quyền
- **WHEN** quản lý cửa hàng mở thẳng `/admin/danh-gia`
- **THEN** bị từ chối
