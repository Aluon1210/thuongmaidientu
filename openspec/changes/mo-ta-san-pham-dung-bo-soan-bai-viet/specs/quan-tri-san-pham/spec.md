## ADDED Requirements

### Requirement: Soạn mô tả sản phẩm như bài viết

Trang thêm và sửa sản phẩm MUST cung cấp một phần mô tả chi tiết với định dạng chữ, màu, tô nền, căn lề, tiêu đề, danh sách, bảng, ảnh từ kho có mô tả và thay kích thước, sắp xếp khối, hoàn tác và làm lại như trình soạn bài viết.

#### Scenario: Soạn rồi mở lại

- **WHEN** người có quyền tại đơn vị gốc nhập mô tả, đổi thứ tự đoạn và ảnh, định dạng rồi lưu sản phẩm
- **THEN** mở lại sản phẩm giữ được nội dung, thứ tự và định dạng; nội dung thuộc chính sản phẩm

#### Scenario: Thao tác bằng bàn phím và trên điện thoại

- **WHEN** người soạn dùng bàn phím hoặc màn hình hẹp
- **THEN** có thể chuyển khối bằng nút lên xuống, định dạng và lưu qua cùng biểu mẫu

#### Scenario: Nội dung cũ và nội dung quá dài

- **WHEN** người soạn mở mô tả văn bản cũ
- **THEN** chữ và xuống dòng được giữ; nội dung vượt giới hạn hiện có báo lỗi tại mô tả và không lưu

#### Scenario: Không đủ quyền

- **WHEN** người không có quyền sửa hoặc đang ngoài đơn vị gốc truy cập trang sửa sản phẩm
- **THEN** hệ thống từ chối sửa mô tả như các thông tin sản phẩm khác
