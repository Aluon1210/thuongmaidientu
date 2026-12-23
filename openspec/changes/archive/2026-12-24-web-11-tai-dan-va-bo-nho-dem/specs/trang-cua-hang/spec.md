## ADDED Requirements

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
