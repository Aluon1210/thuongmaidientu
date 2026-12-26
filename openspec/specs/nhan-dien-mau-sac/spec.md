# nhan-dien-mau-sac Specification

## Purpose

Quy định cách phối màu nhất quán cho trang bán hàng và trang quản trị theo hướng của Apple: nền trắng, chữ gần đen, một màu nhấn duy nhất là Cherry trầm cho những gì bấm được hoặc đang được chọn. Chốt ngày 26/12/2026, thay quyết định trước đó chỉ dùng Cherry cho dấu chấm thương hiệu.

## Requirements

### Requirement: Nền trắng, Cherry là màu nhấn cho thao tác

Trang bán hàng và trang quản trị MUST dùng nền trắng (`#FFFFFF`), khối phụ xám rất nhạt (`#F5F5F7`) và chữ gần đen (`#1D1D1F`). Cherry trầm `#A9566A` (rê chuột hoặc nhấn: `#873D52`) MUST là màu của nút chính, liên kết chữ, mục đang chọn, ô đánh dấu và lấy nét bàn phím. MUST NOT dùng Cherry cho nền diện rộng, tiêu đề, giá tiền hoặc chữ thường không bấm được.

#### Scenario: Khách xem trang bán hàng

- **WHEN** khách mở trang chủ, danh sách, chi tiết sản phẩm hoặc giỏ hàng
- **THEN** nền trang trắng, nút chính như "Thêm vào giỏ" và mục đang chọn màu Cherry, còn giá và tiêu đề màu chữ chính

#### Scenario: Nhân viên làm việc trong trang quản trị

- **WHEN** nhân viên mở một màn hình quản trị
- **THEN** nút chính, công tắc, mục menu đang mở và liên kết dùng Cherry; bảng dữ liệu và nền giữ màu trắng, xám; nút xóa vẫn đỏ

### Requirement: Màu trạng thái giữ ý nghĩa riêng

Màu thành công, cảnh báo, lỗi, còn hàng và hết hàng MUST tiếp tục phân biệt theo ý nghĩa hiện tại và MUST NOT bị thay bằng màu Cherry. Trạng thái MUST có nhãn hoặc dấu hiệu khác ngoài màu khi màu sắc là thông tin duy nhất có thể nhận biết.

#### Scenario: Hiển thị kết quả nghiệp vụ

- **WHEN** giao diện hiển thị thành công, cảnh báo, lỗi hoặc tình trạng hàng
- **THEN** màu và nội dung của trạng thái vẫn phân biệt được với màu thương hiệu Cherry và không dựa riêng vào sắc màu

### Requirement: Màu chữ và điều khiển đủ độ tương phản

Các tổ hợp màu chữ, biểu tượng, nền và đường viền có chức năng MUST đủ tương phản để nhận biết; trạng thái lấy nét bàn phím MUST vẫn rõ ràng (viền Cherry 2px, 4,97:1 trên trắng).

#### Scenario: Đọc nội dung và thao tác bằng bàn phím

- **WHEN** người dùng đọc chữ hoặc lần lượt đưa tiêu điểm bàn phím qua các điều khiển
- **THEN** chữ thường đạt tương phản ít nhất 4,5:1, biểu tượng và đường viền điều khiển cần thiết đạt ít nhất 3:1, và vị trí lấy nét nhìn thấy rõ

#### Scenario: Xem trên màn hình nhỏ

- **WHEN** người dùng mở trang bán hàng hoặc trang quản trị trên màn hình điện thoại
- **THEN** các điểm nhấn Cherry vẫn có thể nhận biết, không che khuất nội dung và không làm giảm khả năng thao tác
