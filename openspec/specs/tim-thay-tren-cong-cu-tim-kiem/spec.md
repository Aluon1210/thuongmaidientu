# Hỗ trợ công cụ tìm kiếm

## Purpose

Để máy tìm kiếm và người được chia sẻ liên kết đọc đúng trang bán hàng và tin tức, còn trang riêng của khách và trang quản trị không bị lập chỉ mục.

## Requirements

### Requirement: Thẻ mô tả và địa chỉ chuẩn

Trang chủ, trang cửa hàng, trang sản phẩm và các trang tin MUST có đúng một thẻ tiêu đề, kèm mô tả, địa chỉ chuẩn theo `APP_URL` và ảnh chia sẻ khi có ảnh.

#### Scenario: Sản phẩm có và không có ảnh

- **WHEN** mở trang sản phẩm
- **THEN** có thẻ mô tả và địa chỉ chuẩn không kèm tham số phiên bản, khu vực; chỉ có thẻ ảnh khi sản phẩm có ảnh

### Requirement: Chặn lập chỉ mục trang riêng

Mọi trang ngoài danh sách trang công khai MUST trả header `X-Robots-Tag: noindex`.

#### Scenario: Giỏ hàng, đăng nhập, quản trị

- **WHEN** máy tìm kiếm tải trang giỏ hàng, đăng nhập hoặc quản trị
- **THEN** phản hồi có header `noindex`

### Requirement: Sơ đồ trang chỉ gồm trang đang hiện

`/sitemap.xml` MUST gồm trang chủ, cửa hàng, nhóm hàng có sản phẩm, sản phẩm đang hiện, trang tin, tin đã đến giờ và chuyên mục có bài; MUST NOT gồm trang khác. `/robots.txt` MUST ghi địa chỉ sơ đồ và không chặn trang nào.

#### Scenario: Ẩn và hẹn giờ

- **WHEN** sản phẩm bị ẩn hoặc bài chưa được hiện
- **THEN** không có trong sơ đồ; bài hẹn giờ tự vào khi đến giờ

### Requirement: Dữ liệu có cấu trúc của sản phẩm

Trang sản phẩm MUST in `Product` JSON-LD với giá và tình trạng còn hàng khớp trang, số sao chỉ từ đánh giá đã duyệt, an toàn khi nội dung chứa thẻ đóng `script`.

#### Scenario: Hết hàng

- **WHEN** phiên bản hết ở mọi cửa hàng
- **THEN** ghi `OutOfStock`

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
