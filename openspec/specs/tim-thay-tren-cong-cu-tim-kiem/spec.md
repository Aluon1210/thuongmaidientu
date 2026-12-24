# tim-thay-tren-cong-cu-tim-kiem Specification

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
