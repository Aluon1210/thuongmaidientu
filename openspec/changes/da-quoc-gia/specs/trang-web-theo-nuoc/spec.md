## Purpose

Cho khách trên trang bán hàng chọn nước mua hàng, rồi thấy giá, cửa hàng, hàng còn, nơi giao và ngôn ngữ của đúng nước đó.

## ADDED Requirements

### Requirement: Khách chọn nước mua hàng

Đầu mọi trang bán hàng MUST có bộ chọn nước, đặt cạnh bộ chọn ngôn ngữ, liệt kê các nước đang có ít nhất một cửa hàng nhận đơn trực tuyến. Lần đầu vào, nước mặc định MUST là Việt Nam. Lựa chọn MUST được giữ cho các lần vào sau trên cùng trình duyệt, và MUST dùng được bằng bàn phím.

#### Scenario: Khách chọn Lào

- **WHEN** khách chọn "Lào" ở bộ chọn nước
- **THEN** trang tải lại với giá, cửa hàng và hàng còn của Lào

#### Scenario: Khách quay lại hôm sau

- **Trước đó** khách đã chọn Lào
- **WHEN** khách mở lại trang chủ trên cùng trình duyệt
- **THEN** trang hiện theo Lào

#### Scenario: Nước chưa có cửa hàng nhận đơn

- **WHEN** Lào chưa có cửa hàng nào bật nhận đơn trực tuyến
- **THEN** bộ chọn không có Lào

#### Scenario: Gửi thẳng nước không hỗ trợ

- **WHEN** yêu cầu gửi lên một mã nước không có trong danh sách
- **THEN** trang dùng Việt Nam

### Requirement: Giá và hàng còn theo nước đang chọn

Trang chủ, danh mục, chi tiết sản phẩm và giỏ hàng MUST hiện giá của nước đang chọn kèm ký hiệu tiền tệ. Chỉ biến thể có giá ở nước đó MUST hiện là đang bán. Hàng còn, khoảng cách và danh sách cửa hàng MUST chỉ tính cửa hàng đang hoạt động của nước đó.

#### Scenario: Cùng sản phẩm ở hai nước

- **Trước đó** biến thể có giá 15.990.000 ₫ ở Việt Nam và 13.500.000 ₭ ở Lào
- **WHEN** khách chọn Lào rồi mở trang sản phẩm
- **THEN** giá hiện 13.500.000 ₭

#### Scenario: Sản phẩm chưa bán ở Lào

- **WHEN** biến thể chưa có giá ở Lào và khách đang chọn Lào
- **THEN** biến thể không hiện trong danh mục, mở thẳng đường dẫn thì báo chưa bán ở nước này

#### Scenario: Chỉ cửa hàng Lào còn hàng

- **WHEN** khách đang chọn Việt Nam và chỉ cửa hàng ở Lào còn món đó
- **THEN** trang báo hết hàng, không hiện cửa hàng ở Lào

### Requirement: Đổi nước khi giỏ đã có hàng

Khi khách đổi nước, giỏ MUST giữ các món đã chọn và tính lại giá theo nước mới. Món không bán ở nước mới MUST được đánh dấu và MUST NOT đặt được cho tới khi khách bỏ nó khỏi giỏ.

#### Scenario: Đổi sang Lào với giỏ có hai món

- **Trước đó** giỏ có món X (có giá ở Lào) và món Y (chưa bán ở Lào)
- **WHEN** khách đổi sang Lào
- **THEN** X hiện giá kíp, Y hiện "Chưa bán ở Lào" và nút đặt hàng bị khóa kèm lý do

### Requirement: Đơn đặt thuộc nước đang chọn

Đơn đặt trên trang web MUST được giao cho cửa hàng ở nước khách đang chọn, tính bằng tiền của nước đó. Địa chỉ giao MUST chọn theo danh sách tỉnh, huyện của nước đó. Máy chủ MUST từ chối đơn có cửa hàng giao, giá hoặc địa chỉ không thuộc nước đang chọn.

#### Scenario: Khách ở Lào đặt hàng

- **WHEN** khách đang chọn Lào đặt một đơn giao về Viêng Chăn
- **THEN** đơn thuộc một cửa hàng ở Lào, tổng tiền bằng kíp

#### Scenario: Gửi thẳng cửa hàng nước khác

- **WHEN** khách đang chọn Lào gửi lên máy chủ đơn chỉ định cửa hàng ở Việt Nam
- **THEN** hệ thống từ chối và không tạo đơn

### Requirement: Tiếng Lào trên trang bán hàng

Bộ chọn ngôn ngữ MUST có tiếng Lào. Chữ giao diện tiếng Lào MUST lấy từ bản dịch soạn tay. Chữ chưa có bản dịch MUST hiện bằng tiếng Việt, không để trống và không hiện mã. Nội dung do người dùng soạn (tên, mô tả sản phẩm, bài viết) MUST hiện bản gốc khi chưa có bản tiếng Lào.

#### Scenario: Khách chọn tiếng Lào

- **WHEN** khách chọn tiếng Lào
- **THEN** nhãn, nút và thông báo đã có bản dịch hiện bằng tiếng Lào, phần còn lại hiện tiếng Việt

#### Scenario: Máy dịch tự động không hỗ trợ tiếng Lào

- **WHEN** khách chọn tiếng Lào ở trang có nội dung chưa dịch
- **THEN** trang không gửi yêu cầu dịch tự động và hiện bản gốc
