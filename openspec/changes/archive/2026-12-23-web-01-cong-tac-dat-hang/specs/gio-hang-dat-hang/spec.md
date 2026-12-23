## ADDED Requirements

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
