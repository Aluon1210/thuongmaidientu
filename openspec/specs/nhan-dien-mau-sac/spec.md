# nhan-dien-mau-sac Specification

## Purpose

Quy định cách phối màu nhất quán, nhẹ nhàng cho trang bán hàng và trang quản trị. Sắc Cherry được dùng như chi tiết nhận diện có chọn lọc, không lấn át nội dung, dữ liệu hay màu biểu đạt trạng thái.

## Requirements

### Requirement: Màu Cherry chỉ tạo điểm nhấn giới hạn

Giao diện trang bán hàng và trang quản trị MUST dùng sắc Cherry trầm cho một số chi tiết nhận diện nhỏ đã chọn, trên nền và thành phần trung tính. MUST NOT dùng Cherry làm màu phủ diện rộng, màu nền của toàn bộ điều hướng, hoặc màu mặc định cho mọi nút và liên kết.

#### Scenario: Khách xem trang bán hàng

- **WHEN** khách mở trang chủ, danh sách hoặc chi tiết sản phẩm
- **THEN** phần lớn giao diện vẫn trung tính và chỉ một vài chi tiết như dấu nhận diện nhỏ, biểu tượng hành động hoặc nét chỉ mục được nhấn bằng Cherry

#### Scenario: Nhân viên làm việc trong trang quản trị

- **WHEN** nhân viên mở một màn hình quản trị
- **THEN** các vùng điều hướng, bảng dữ liệu và nút thông thường giữ màu trung tính; Cherry chỉ xuất hiện ở chi tiết nhận diện hoặc tương tác được chọn

### Requirement: Màu trạng thái giữ ý nghĩa riêng

Màu thành công, cảnh báo, lỗi, còn hàng và hết hàng MUST tiếp tục phân biệt theo ý nghĩa hiện tại và MUST NOT bị thay bằng màu Cherry. Trạng thái MUST có nhãn hoặc dấu hiệu khác ngoài màu khi màu sắc là thông tin duy nhất có thể nhận biết.

#### Scenario: Hiển thị kết quả nghiệp vụ

- **WHEN** giao diện hiển thị thành công, cảnh báo, lỗi hoặc tình trạng hàng
- **THEN** màu và nội dung của trạng thái vẫn phân biệt được với màu thương hiệu Cherry và không dựa riêng vào sắc màu

### Requirement: Màu chữ và điều khiển đủ độ tương phản

Các tổ hợp màu chữ, biểu tượng, nền và đường viền có chức năng MUST đủ tương phản để nhận biết; trạng thái lấy nét bàn phím MUST vẫn rõ ràng mà không phụ thuộc vào Cherry.

#### Scenario: Đọc nội dung và thao tác bằng bàn phím

- **WHEN** người dùng đọc chữ hoặc lần lượt đưa tiêu điểm bàn phím qua các điều khiển
- **THEN** chữ thường đạt tương phản ít nhất 4,5:1, biểu tượng và đường viền điều khiển cần thiết đạt ít nhất 3:1, và vị trí lấy nét nhìn thấy rõ

#### Scenario: Xem trên màn hình nhỏ

- **WHEN** người dùng mở trang bán hàng hoặc trang quản trị trên màn hình điện thoại
- **THEN** các điểm nhấn Cherry vẫn có thể nhận biết, không che khuất nội dung và không làm giảm khả năng thao tác
