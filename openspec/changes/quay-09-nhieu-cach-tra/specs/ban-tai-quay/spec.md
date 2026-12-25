## ADDED Requirements

### Requirement: Trả một đơn tại quầy bằng nhiều cách

Máy chủ MUST nhận nhiều khoản trả (tiền mặt, chuyển khoản, thẻ, ví) và ghi mỗi khoản một dòng gắn ca; tổng ghi MUST bằng số phải trả sau giảm giá và trừ điểm. Chỉ tiền mặt MUST được đưa dư. Tiền trong két MUST chỉ tính tiền mặt và thu hộ. Hủy đơn MUST hoàn mỗi khoản đúng hình thức đã thu.

#### Scenario: Một phần tiền mặt, một phần thẻ

- **Trước đó** đơn phải trả 500.000đ
- **WHEN** thu 200.000đ tiền mặt và 300.000đ thẻ
- **THEN** có hai dòng thanh toán và tiền trong két chỉ tăng 200.000đ

#### Scenario: Lệch một đồng

- **WHEN** các khoản cộng lại thiếu hoặc thẻ dư 1đ
- **THEN** máy chủ từ chối, không ghi gì
