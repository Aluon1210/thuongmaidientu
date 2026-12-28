# Giỏ hàng và đặt hàng

## Purpose

Quy định cách khách bỏ hàng vào giỏ và đặt hàng thu hộ trên trang web.

## Requirements

### Requirement: Giỏ hàng giữ đúng biến thể

Giỏ hàng MUST lưu biến thể và số lượng từ 1 đến 10, giữ được khi tải lại trang và khi đăng nhập. Giỏ MUST NOT nhận biến thể không còn được bán trên trang web.

#### Scenario: Sản phẩm có nhiều biến thể

- **WHEN** khách bấm "Thêm vào giỏ" ở sản phẩm có từ hai biến thể đang bán
- **THEN** khách được chọn biến thể, thấy giá từng biến thể, rồi mới thêm vào giỏ

#### Scenario: Khách đăng nhập sau khi bỏ hàng vào giỏ

- **Trước đó** khách chưa đăng nhập đã có hàng trong giỏ
- **WHEN** khách đăng nhập
- **THEN** giỏ còn nguyên

#### Scenario: Hàng ngừng bán khi đang nằm trong giỏ

- **WHEN** biến thể trong giỏ không còn được bán và khách mở giỏ
- **THEN** dòng đó được bỏ và khách được báo

#### Scenario: Giỏ trống

- **WHEN** khách mở giỏ không có món nào
- **THEN** trang báo giỏ trống và có nút về trang sản phẩm

### Requirement: Chỉ khách đã xác nhận email được đặt hàng

Đặt hàng MUST cần đăng nhập và email đã xác nhận.

#### Scenario: Chưa đăng nhập

- **WHEN** khách chưa đăng nhập bấm đặt hàng
- **THEN** khách được đưa tới đăng nhập rồi quay lại giỏ

### Requirement: Đơn đặt trên trang web

Đặt hàng MUST tạo đơn trực tuyến trạng thái `cho_xac_nhan` với tên, số điện thoại, địa chỉ người nhận, gắn một khách hàng theo số điện thoại, cùng một lần thanh toán `thu_ho` trạng thái `cho_thanh_toan`. Giá, giá vốn, thuế suất MUST đọc từ cơ sở dữ liệu lúc đặt. Đặt hàng MUST NOT trừ tồn kho.

#### Scenario: Đặt thành công

- **WHEN** khách điền đủ thông tin và bấm đặt hàng
- **THEN** đơn được tạo, giỏ được xóa, khách thấy mã đơn, cửa hàng giao và tổng tiền phải trả khi nhận

#### Scenario: Thiếu hoặc sai thông tin

- **WHEN** tên, địa chỉ để trống hoặc số điện thoại không phải 10 chữ số bắt đầu bằng 0
- **THEN** không tạo đơn và lỗi hiện cạnh ô sai

#### Scenario: Giá đổi trong lúc khách đang xem giỏ

- **WHEN** giá một món đổi sau khi khách mở giỏ, rồi khách bấm đặt hàng
- **THEN** không tạo đơn, trang hiện tổng mới và khách bấm đặt lại nếu đồng ý

#### Scenario: Bấm đặt hai lần

- **WHEN** khách bấm nút đặt hàng hai lần liên tiếp
- **THEN** chỉ có một đơn

### Requirement: Một cửa hàng giao cả đơn

Đơn MUST được gán cho cửa hàng đang hoạt động và đang nhận đơn trực tuyến, gần khu vực giao nhất, cách dưới bán kính giao trong Cài đặt, có đủ số lượng của mọi món trong giỏ.

#### Scenario: Cửa hàng gần nhất thiếu một món

- **WHEN** cửa hàng gần nhất thiếu một món nhưng cửa hàng xa hơn đủ mọi món
- **THEN** đơn được gán cho cửa hàng xa hơn

#### Scenario: Không cửa hàng nào đủ

- **WHEN** không cửa hàng nào trong bán kính giao có đủ mọi món
- **THEN** không tạo đơn và trang chỉ ra món không đủ

### Requirement: Công tắc nhận đơn trực tuyến

Trang Cài đặt MUST có công tắc "Nhận đơn trên trang web", mặc định tắt. Khi tắt, máy chủ MUST NOT tạo đơn trực tuyến, khách vẫn MUST xem được sản phẩm, giá, nơi còn hàng và đơn đã đặt, còn trang khách MUST NOT hiện nút mua, biểu tượng giỏ hay lời mời đặt hàng. Các yêu cầu khác về nút mua và các bước đặt hàng chỉ áp dụng khi công tắc bật.

#### Scenario: Gửi đơn khi công tắc đang tắt

- **Trước đó** khách đã mở trang giỏ hàng lúc công tắc còn bật
- **WHEN** chủ tắt công tắc rồi khách bấm "Đặt hàng"
- **THEN** không có đơn nào được tạo và khách thấy thông báo trang web đang tạm ngừng nhận đơn

#### Scenario: Xem sản phẩm khi công tắc đang tắt

- **Trước đó** công tắc đang tắt
- **WHEN** khách mở trang chủ, trang cửa hàng hoặc trang sản phẩm
- **THEN** khách thấy sản phẩm và giá, không thấy "Thêm vào giỏ", "Mua ngay" hay biểu tượng giỏ

#### Scenario: Mở thẳng giỏ hàng khi công tắc đang tắt

- **Trước đó** công tắc đang tắt
- **WHEN** khách mở `/gio-hang`
- **THEN** khách thấy thông báo tạm ngừng nhận đơn, không có biểu mẫu đặt hàng

#### Scenario: Bật lại công tắc

- **Trước đó** khách có hàng trong giỏ rồi công tắc bị tắt
- **WHEN** chủ bật lại công tắc
- **THEN** khách thấy giỏ cũ và đặt được hàng
