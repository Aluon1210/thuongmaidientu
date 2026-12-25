## ADDED Requirements

### Requirement: Mô tả chi tiết trình bày như bài viết

Trang sản phẩm MUST hiển thị một phần mô tả bên dưới thông tin sản phẩm, giữ thứ tự nội dung và định dạng an toàn của bài viết; ảnh vừa màn hình, nội dung dài có xem thêm và thu gọn. Nội dung rỗng MUST được ẩn.

#### Scenario: Đọc mô tả có định dạng

- **WHEN** khách mở sản phẩm đã đăng có mô tả gồm tiêu đề, màu chữ, căn lề và ảnh thay kích thước
- **THEN** nội dung xuất hiện dưới sản phẩm theo thứ tự đã lưu, giữ màu, căn lề và kích thước trong giới hạn màn hình

#### Scenario: Nội dung không an toàn

- **WHEN** mô tả chứa mã chạy hoặc kiểu dáng có thể che giao diện hay tải dữ liệu ngoài
- **THEN** trang loại bỏ các phần đó trước khi hiển thị và giữ nội dung hợp lệ

#### Scenario: Mô tả cũ hoặc rỗng

- **WHEN** sản phẩm có mô tả văn bản thường hoặc mô tả rỗng
- **THEN** văn bản cũ giữ chữ và xuống dòng; vùng mô tả rỗng không hiện
