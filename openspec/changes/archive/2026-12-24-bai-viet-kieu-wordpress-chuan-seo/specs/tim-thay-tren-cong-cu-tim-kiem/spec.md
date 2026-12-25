## ADDED Requirements

### Requirement: Biên tập SEO riêng của bài viết

Người có quyền sửa bài MUST nhập được tiêu đề và mô tả SEO, lưu cùng bài và mở lại để sửa hoặc xóa. Mỗi trường trống MUST lấy từ tiêu đề hoặc nội dung đã lọc tương ứng. Ảnh chia sẻ MUST lấy từ ảnh đại diện khi có. Thay đổi SEO MUST không thay tiêu đề chính và nội dung bài.

#### Scenario: Nhập rồi mở lại

- **WHEN** lưu bài có tiêu đề và mô tả SEO riêng rồi mở lại
- **THEN** các trường giữ nguyên và trang công khai dùng đúng thông tin đã nhập, có đúng một thẻ tiêu đề, mô tả và địa chỉ chuẩn

#### Scenario: Bỏ trống một hoặc cả hai trường

- **WHEN** xóa mô tả SEO nhưng giữ tiêu đề SEO, hoặc bỏ trống cả hai
- **THEN** từng trường trống tự lấy dữ liệu từ bài; bài cũ chưa nhập SEO tiếp tục hoạt động theo quy tắc này

#### Scenario: Nội dung chứa ký tự đặc biệt

- **WHEN** thông tin SEO có dấu nháy, thẻ HTML hoặc chuỗi đóng thẻ `script`
- **THEN** trang và bản xem trước mã hóa an toàn, không chạy mã hoặc làm hỏng cấu trúc trang

### Requirement: Xem trước kết quả tìm kiếm khi biên tập

Hộp SEO MUST hiển thị minh họa địa chỉ, tiêu đề và mô tả dựa trên dữ liệu đang nhập hoặc dữ liệu tự động khi để trống. Hệ thống MUST giải thích đây là minh họa và công cụ tìm kiếm có thể hiển thị khác; gợi ý độ dài MUST không được trình bày như điều kiện bảo đảm thứ hạng.

#### Scenario: Đổi tiêu đề hoặc đường dẫn

- **WHEN** người viết sửa tiêu đề, mô tả hoặc đường dẫn rồi rời ô nhập
- **THEN** bản minh họa cập nhật theo dữ liệu vừa nhập, dùng tên miền cấu hình và không xuất bản bài

#### Scenario: Chưa nhập nội dung

- **WHEN** chưa có tiêu đề hoặc mô tả
- **THEN** hộp minh họa có hướng dẫn dễ hiểu, không hiển thị giá trị rỗng gây nhầm lẫn là lỗi

### Requirement: Dữ liệu có cấu trúc của bài viết

Trang tin đang công khai MUST có dữ liệu `Article` và `BreadcrumbList` hợp lệ với địa chỉ hiện hành theo tên miền cấu hình. Tiêu đề, tác giả, ngày đăng, ngày cập nhật, ảnh khi có và đường dẫn điều hướng MUST khớp nội dung nhìn thấy. Dữ liệu MUST mã hóa an toàn và không bịa thông tin còn thiếu.

#### Scenario: Bài có ảnh và không có ảnh

- **WHEN** khách mở tin đang đăng có ảnh đại diện hoặc không có ảnh
- **THEN** dữ liệu có cấu trúc ghi thông tin thật của bài, chỉ có ảnh khi có ảnh thật; tên tác giả và ngày đăng, cập nhật xuất hiện trên trang

#### Scenario: Địa chỉ chuẩn và điều hướng

- **WHEN** mở bài kèm tham số theo dõi hoặc sau khi đã đổi đường dẫn
- **THEN** thẻ địa chỉ chuẩn và dữ liệu có cấu trúc cùng trỏ tới địa chỉ hiện hành không có tham số; điều hướng có Trang chủ, Tin tức và bài hiện tại

#### Scenario: Tiêu đề hoặc tên người viết có chuỗi đóng thẻ

- **WHEN** dữ liệu có ký tự HTML hoặc chuỗi đóng thẻ `script`
- **THEN** dữ liệu có cấu trúc vẫn đọc được và không tạo thêm mã thực thi

### Requirement: SEO không làm lộ nội dung chưa công khai

Thông tin SEO riêng MUST tuân theo cùng điều kiện xuất bản như bài. Bản nháp, bài chờ duyệt, bài chưa đến giờ, bài trong thùng rác và trang tĩnh MUST NOT xuất hiện trong sơ đồ trang hoặc truy cập được qua địa chỉ tin tức. Xem trước được bảo vệ MUST NOT được đưa vào sơ đồ trang.

#### Scenario: Đến giờ đăng

- **WHEN** tin hẹn giờ đã đến giờ đăng
- **THEN** địa chỉ hiện hành xuất hiện trong danh sách và sơ đồ trang, đồng thời trang bài trả dữ liệu SEO tương ứng

#### Scenario: Chuyển bài về nháp hoặc thùng rác

- **WHEN** bài đang công khai được chuyển về nháp hoặc bỏ vào thùng rác
- **THEN** địa chỉ hiện hành và địa chỉ cũ không trả nội dung; sơ đồ trang loại bài và không chứa địa chỉ xem trước
