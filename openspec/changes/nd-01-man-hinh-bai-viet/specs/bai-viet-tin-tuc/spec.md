## ADDED Requirements

### Requirement: Màn hình soạn bài viết

Người có quyền MUST soạn, đăng, hẹn giờ, bỏ vào thùng rác và khôi phục được tin tức và trang tĩnh trên trang quản trị, chèn ảnh chỉ từ kho ảnh, và người không có quyền MUST NOT mở được màn hình.

#### Scenario: Đường dẫn

- **WHEN** nhập tiêu đề khi đường dẫn còn trống
- **THEN** đường dẫn được tạo từ tiêu đề và sửa được; trùng với bài nào, kể cả bài trong thùng rác, thì báo lỗi

#### Scenario: Thùng rác

- **WHEN** xóa một bài
- **THEN** bài nằm trong thùng rác và khôi phục được

#### Scenario: Ảnh chèn trong nội dung

- **WHEN** lưu bài có ảnh chèn từ kho rồi mở lại và lưu tiếp
- **THEN** ảnh vẫn còn trong nội dung
