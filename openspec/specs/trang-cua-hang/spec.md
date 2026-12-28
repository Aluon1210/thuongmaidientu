# Trang cửa hàng

## Purpose

Quy định khách xem sản phẩm trên trang web: hàng nào được hiện, giá, tồn kho, khoảng cách và đánh giá lấy từ đâu.

## Requirements

### Requirement: Chỉ hiện sản phẩm đang bán trên trang web

Trang cửa hàng MUST chỉ hiện và đếm sản phẩm có trạng thái `da_dang`, thời điểm đăng không sau hiện tại, còn kinh doanh và có ít nhất một biến thể còn kinh doanh.

#### Scenario: Sản phẩm chưa được đăng

- **WHEN** sản phẩm ở trạng thái nháp, chờ duyệt, hẹn giờ ở tương lai hoặc đã ngừng kinh doanh
- **THEN** sản phẩm không có trong danh sách, không được đếm ở danh mục và bộ lọc

### Requirement: Giá và thuộc tính theo biến thể đang bán

Trang MUST lấy giá thấp nhất và các giá trị thuộc tính từ những biến thể còn kinh doanh.

#### Scenario: Ngừng bán biến thể rẻ nhất

- **WHEN** biến thể giá thấp nhất bị tắt
- **THEN** trang hiện giá thấp nhất của các biến thể còn lại và không liệt kê thuộc tính chỉ có ở biến thể đã tắt

### Requirement: Tồn kho và khoảng cách theo cửa hàng

Trang MUST tính còn hàng từ tồn kho lớn hơn 0 tại cửa hàng đang hoạt động và đang nhận đơn trực tuyến, và chọn cửa hàng còn hàng gần khu vực giao nhất theo tọa độ. Kho không được tính là nơi còn hàng.

#### Scenario: Còn hàng gần khách

- **WHEN** cửa hàng còn hàng gần nhất cách khu vực giao dưới bán kính giao trong Cài đặt
- **THEN** trang hiện tên cửa hàng, số km và cho thêm vào giỏ

#### Scenario: Hết hàng

- **WHEN** không cửa hàng nào còn hàng
- **THEN** trang báo tạm hết hàng và không cho thêm vào giỏ

#### Scenario: Cửa hàng chưa nhập tọa độ

- **WHEN** chỉ cửa hàng chưa có tọa độ còn hàng
- **THEN** trang hiện tên cửa hàng, không hiện số km và không cho thêm vào giỏ

### Requirement: Đánh giá và lượt bán là số thật

Số sao và số đánh giá MUST chỉ tính đánh giá đã duyệt. Thứ tự "bán chạy" MUST dựa trên số lượng của đơn hoàn thành, đã trừ hàng trả.

#### Scenario: Chưa có đánh giá

- **WHEN** sản phẩm chưa có đánh giá đã duyệt
- **THEN** trang không hiện số sao và bộ lọc theo sao không chọn sản phẩm đó

### Requirement: Trang trống khi chưa có sản phẩm

Trang MUST mở được khi không có sản phẩm nào đang bán và báo cho khách biết.

#### Scenario: Máy chủ mới cài

- **WHEN** cơ sở dữ liệu chưa có sản phẩm
- **THEN** trang báo cửa hàng chưa có sản phẩm và không hiện hàng viết sẵn

### Requirement: Danh sách đọc theo trang

Trang khách MUST lọc, sắp xếp và phân trang trong truy vấn, và chỉ đọc chi tiết của những sản phẩm đang hiện. Với 1.000 sản phẩm, trang MUST mở dưới 2 giây.

#### Scenario: Nhiều sản phẩm

- **WHEN** khách mở trang sản phẩm khi có 1.000 sản phẩm đang bán
- **THEN** trang hiện 12 sản phẩm đầu và tổng số khớp bộ lọc

### Requirement: Bộ nhớ đệm không làm sai giá và còn hàng

Giá và còn hàng trên trang khách MUST đúng ngay sau khi giá, sản phẩm, cửa hàng hoặc tồn kho được đổi qua ứng dụng. Đặt hàng và giỏ hàng MUST NOT đọc bộ nhớ đệm. Bộ nhớ đệm MUST NOT chứa đơn, tài khoản hay giỏ hàng.

#### Scenario: Đổi giá

- **WHEN** giá một biến thể được sửa trong `/admin`
- **THEN** lần mở trang khách kế tiếp hiện giá mới, kể cả khi lọc và sắp theo giá

#### Scenario: Hết hàng

- **WHEN** cửa hàng xác nhận đơn lấy hết hàng của một sản phẩm
- **THEN** lần mở trang khách kế tiếp báo hết hàng

### Requirement: Tự tải thêm khi cuộn

Trang danh sách MUST tự tải thêm khi khách cuộn tới cuối danh sách, hiện khung chờ trong lúc tải, và MUST giữ nút "Xem thêm".

#### Scenario: Cuộn tới cuối

- **WHEN** khách cuộn tới cuối danh sách còn sản phẩm chưa hiện
- **THEN** trang hiện thêm 12 sản phẩm; sau 3 lần tự tải thì chờ khách bấm "Xem thêm"
