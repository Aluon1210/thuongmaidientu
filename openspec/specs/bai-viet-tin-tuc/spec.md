# bai-viet-tin-tuc Specification

## Purpose

Quy định việc soạn, đăng, hẹn giờ, bỏ vào thùng rác tin tức và trang tĩnh, và giữ cho nội dung hiện ra trang web an toàn.

## Requirements

### Requirement: Soạn tin tức và trang tĩnh
Hệ thống MUST lưu tin tức và trang tĩnh với tiêu đề, đường dẫn không trùng (kể cả với bài trong thùng rác), nội dung, ảnh đại diện và người viết. Xem cần quyền; tạo, sửa, xóa, khôi phục MUST cần thêm việc đang làm ở đơn vị gốc.

#### Scenario: Không có quyền
- **WHEN** nhân viên không được cấp quyền bài viết mở danh sách bài
- **THEN** bị từ chối

#### Scenario: Xóa và khôi phục
- **WHEN** xóa một bài rồi khôi phục
- **THEN** bài nằm trong thùng rác, giữ đường dẫn, rồi trở lại như cũ

### Requirement: Đăng và hẹn giờ
Bài MUST có trạng thái bản nháp, chờ duyệt, đã đăng như sản phẩm. Chỉ bài đã đăng, đã đến giờ và không nằm trong thùng rác MUST được coi là đang hiện.

#### Scenario: Hẹn giờ
- **WHEN** bài đã đăng có thời điểm đăng ở tương lai
- **THEN** chưa hiện, đến giờ thì tự hiện

### Requirement: Nội dung an toàn khi hiện
Nội dung đưa ra trang web MUST được lọc, không còn mã chạy được.

#### Scenario: Chèn mã lạ
- **WHEN** nội dung có thẻ `script`, thuộc tính sự kiện hoặc liên kết `javascript:`
- **THEN** các phần đó bị bỏ, định dạng và ảnh thường vẫn còn

### Requirement: Giữ ảnh đang chèn trong bài
Ảnh trong kho đang được chèn vào nội dung một bài, kể cả bài trong thùng rác, MUST NOT xóa được.

#### Scenario: Xóa ảnh đang chèn
- **WHEN** xóa ảnh mà nội dung bài còn đường dẫn tới ảnh đó
- **THEN** bị chặn

### Requirement: Chuyên mục tin tức
Hệ thống MUST cho đặt chuyên mục theo quan hệ cha – con nhiều cấp, đường dẫn không trùng, và MUST không cho một chuyên mục làm cha của chính nó hay của cấp trên nó. Một tin tức MUST chọn được nhiều chuyên mục; trang tĩnh không có chuyên mục.

#### Scenario: Chọn cha thành vòng
- **WHEN** đặt chuyên mục cha là chính nó hoặc một chuyên mục con cháu của nó
- **THEN** bị từ chối

#### Scenario: Một bài nhiều chuyên mục
- **WHEN** soạn một tin tức và chọn hai chuyên mục
- **THEN** bài thuộc cả hai

### Requirement: Không xóa chuyên mục đang dùng
Hệ thống MUST không xóa chuyên mục còn chuyên mục con hoặc còn bài viết, kể cả bài trong thùng rác, và MUST nói lý do.

#### Scenario: Còn bài trong thùng rác
- **WHEN** xóa chuyên mục chỉ còn bài nằm trong thùng rác
- **THEN** không xóa được và thấy lý do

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
