# Trang chi tiết sản phẩm

## Purpose

Quy định trang riêng của một sản phẩm đang bán: thông tin được hiện, cách chọn phiên bản, cửa hàng còn hàng, thêm vào giỏ và mua ngay.

## Requirements

### Requirement: Trang của một sản phẩm đang bán

Mỗi sản phẩm đang bán MUST có trang `/san-pham/{duong_dan}` mở được khi chưa đăng nhập. Trang MUST hiện tên, ảnh, giá, bảo hành, mô tả và đánh giá đã duyệt, và MUST NOT hiện giá vốn, số lượng tồn hay email người đánh giá. Ảnh và tên trên thẻ sản phẩm MUST dẫn tới trang này.

#### Scenario: Mở từ thẻ sản phẩm

- **WHEN** khách bấm ảnh hoặc tên trên thẻ sản phẩm
- **THEN** trang của đúng sản phẩm đó mở ra

#### Scenario: Sản phẩm chưa đăng hoặc đã ngừng bán

- **WHEN** khách mở đường dẫn của sản phẩm chưa đăng, chưa tới giờ đăng, đã ngừng kinh doanh hoặc không tồn tại
- **THEN** trang trả về "không tìm thấy"

#### Scenario: Chưa có ảnh, mô tả hoặc đánh giá

- **WHEN** sản phẩm không có ảnh, mô tả hay đánh giá đã duyệt
- **THEN** trang dùng hình vẽ theo nhóm và ẩn phần còn trống

### Requirement: Chọn phiên bản

Trang MUST cho chọn từng phiên bản đang bán và cập nhật giá, ảnh của phiên bản và nơi còn hàng theo phiên bản đang chọn. Phiên bản đang chọn MUST nằm trong địa chỉ trang để gửi cho người khác được.

#### Scenario: Đổi phiên bản

- **WHEN** khách chọn phiên bản khác
- **THEN** giá và danh sách cửa hàng còn hàng đổi theo phiên bản đó

#### Scenario: Địa chỉ trang chỉ tới phiên bản của sản phẩm khác

- **WHEN** khách sửa địa chỉ trang thành mã phiên bản không thuộc sản phẩm đang xem
- **THEN** trang chọn phiên bản mặc định và không hiện gì của sản phẩm kia

### Requirement: Còn hàng ở đâu và thêm vào giỏ

Trang MUST liệt kê cửa hàng đang hoạt động kèm "Còn" hoặc "Hết" cho phiên bản đang chọn, gần khu vực giao trước, và đổi được khu vực giao. Nút "Thêm vào giỏ" MUST chỉ bấm được khi có cửa hàng còn hàng trong bán kính giao.

#### Scenario: Thêm vào giỏ

- **WHEN** phiên bản đang chọn còn ở cửa hàng giao được và khách bấm "Thêm vào giỏ"
- **THEN** đúng phiên bản đó vào giỏ và số trên biểu tượng giỏ tăng

#### Scenario: Hết hàng quanh khu vực

- **WHEN** không cửa hàng nào trong bán kính giao còn phiên bản đang chọn
- **THEN** nút bị khóa và trang nói rõ còn ở đâu, hoặc tạm hết ở mọi cửa hàng

### Requirement: Mua nhanh và xem sản phẩm cùng nhóm

Trang MUST cho chọn phiên bản theo từng thuộc tính, có "Mua ngay" đưa phiên bản đang chọn vào giỏ rồi mở giỏ hàng, giữ nút mua trong tầm tay khi cuộn, và gợi ý sản phẩm đang bán cùng nhóm.

#### Scenario: Mua ngay

- **WHEN** phiên bản đang chọn giao được và khách bấm "Mua ngay"
- **THEN** phiên bản đó vào giỏ và trang giỏ hàng mở ra

#### Scenario: Đổi một thuộc tính

- **WHEN** khách đổi màu khi đang chọn một dung lượng
- **THEN** dung lượng được giữ nếu có phiên bản khớp

#### Scenario: Sản phẩm cùng nhóm

- **WHEN** nhóm có sản phẩm khác đang bán
- **THEN** trang hiện tối đa 5 sản phẩm, không gồm sản phẩm đang xem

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
