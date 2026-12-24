## ADDED Requirements

### Requirement: Chỉ tin đang hiện ra trang web
Truy vấn tin cho trang web MUST chỉ trả bài loại tin tức đã đăng, đã đến giờ và không ở trong thùng rác, mới nhất trước. Trang của một chuyên mục MUST gồm cả bài của các chuyên mục con.

#### Scenario: Mở thẳng bài chưa được hiện
- **WHEN** khách mở đường dẫn của bản nháp, bài chờ duyệt, bài chưa đến giờ, bài trong thùng rác hoặc trang tĩnh
- **THEN** báo không tìm thấy

#### Scenario: Đến giờ hẹn
- **WHEN** giờ đăng đã qua
- **THEN** bài có trong danh sách, không cần thao tác gì thêm

#### Scenario: Chuyên mục cha
- **WHEN** xem chuyên mục có bài ở chuyên mục con
- **THEN** bài đó hiện một lần
