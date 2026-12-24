## ADDED Requirements

### Requirement: Trang tin tức cho khách

Trang web MUST cho khách xem danh sách tin mới nhất trước có phân trang, tin theo chuyên mục và từng bài, có liên kết "Tin tức" ở đầu trang và tin mới ở trang chủ. Bài chưa được hiện MUST NOT xem được, kể cả khi mở thẳng đường dẫn.

#### Scenario: Xem danh sách và bài

- **WHEN** khách mở "Tin tức" rồi chọn một bài
- **THEN** thấy tiêu đề, giờ đăng theo giờ cửa hàng và nội dung đã lọc

#### Scenario: Bài chưa được hiện

- **WHEN** khách mở thẳng đường dẫn bản nháp, bài chờ duyệt, bài chưa đến giờ hoặc bài trong thùng rác
- **THEN** trang báo không tìm thấy

#### Scenario: Chưa có tin

- **WHEN** chưa có bài nào được hiện
- **THEN** trang chủ không có khối tin, trang danh sách báo chưa có tin
