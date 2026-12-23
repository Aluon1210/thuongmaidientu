# Thay đổi đặc tả

## Purpose

Quy định khách xem sản phẩm trên trang web: hàng nào được hiện, giá, tồn kho, khoảng cách và đánh giá lấy từ đâu.

## ADDED Requirements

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

Trang MUST tính còn hàng từ tồn kho lớn hơn 0 tại cửa hàng đang hoạt động, và chọn cửa hàng còn hàng gần khu vực giao nhất theo tọa độ. Kho không được tính là nơi còn hàng.

#### Scenario: Còn hàng gần khách

- **WHEN** cửa hàng còn hàng gần nhất cách khu vực giao dưới 100 km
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
