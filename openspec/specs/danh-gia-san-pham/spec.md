# danh-gia-san-pham Specification

## Purpose

Quy định gửi, duyệt, trả lời đánh giá sản phẩm và giữ kín email người gửi.

## Requirements

### Requirement: Đánh giá phải duyệt mới hiện
Khách MUST gửi được đánh giá 1–5 sao cho sản phẩm đang hiện trên trang web; đánh giá MUST NOT hiện hay tính điểm trước khi được duyệt. Email của người gửi MUST NOT xuất hiện trên trang web, trong dữ liệu trả về hay nhật ký.

#### Scenario: Gửi rồi duyệt
- **WHEN** đánh giá được duyệt
- **THEN** điểm và số lượt trên trang web đổi ngay

#### Scenario: Máy gửi rác
- **WHEN** ô bẫy có nội dung hoặc gửi quá giới hạn
- **THEN** không có dòng nào được lưu thêm

#### Scenario: Gửi hai lần cùng lúc
- **WHEN** một tài khoản gửi hai lần cùng lúc cho một sản phẩm
- **THEN** chỉ có một dòng

### Requirement: Duyệt và trả lời ở đơn vị gốc
Chỉ chủ hoặc người được cấp quyền đang làm ở đơn vị gốc MUST duyệt, từ chối, trả lời được; mỗi đánh giá MUST chỉ được trả lời một lần.

#### Scenario: Hai người cùng trả lời
- **WHEN** hai người bấm trả lời cùng lúc
- **THEN** một người được, người kia được báo đã trả lời

#### Scenario: Quản lý cửa hàng
- **WHEN** quản lý đang làm ở cửa hàng mở hoặc duyệt đánh giá
- **THEN** bị từ chối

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
