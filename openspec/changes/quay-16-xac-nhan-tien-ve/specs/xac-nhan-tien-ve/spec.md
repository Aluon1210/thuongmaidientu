## ADDED Requirements

### Requirement: Mỗi giao dịch tiền về chỉ ghi một lần
Hệ thống MUST ghi mỗi mã giao dịch tối đa một khoản tiền về, kể cả khi hai lần báo tới cùng lúc. Báo tự động lặp lại MUST được nhận mà không ghi thêm; bấm tay với mã đã dùng MUST bị từ chối.

#### Scenario: Báo lặp ba lần
- **WHEN** cùng một thông báo gửi ba lần
- **THEN** chỉ có một khoản tiền về

#### Scenario: Bấm tay dùng lại mã
- **WHEN** thu ngân nhập mã giao dịch đã ghi
- **THEN** bị từ chối và không ghi gì

### Requirement: Đơn chuyển khoản chỉ hoàn thành khi đủ tiền
Đơn tại quầy có khoản chuyển khoản MUST chỉ hoàn thành khi tổng tiền về chưa gắn đơn mang nội dung của giỏ đúng bằng tổng các khoản chuyển khoản, trong cùng giao dịch cơ sở dữ liệu với đơn. Mỗi khoản tiền về MUST thành một dòng `thanh_toan` có mã giao dịch và MUST NOT được dùng cho đơn thứ hai.

#### Scenario: Thiếu 1.000 đồng
- **WHEN** tiền về ít hơn khoản chuyển khoản 1.000 đồng
- **THEN** không tạo đơn, khoản tiền nằm trong danh sách chưa khớp

#### Scenario: Thừa tiền
- **WHEN** tiền về nhiều hơn khoản chuyển khoản
- **THEN** không tạo đơn

#### Scenario: Chuyển hai lần
- **WHEN** hai khoản cộng lại đúng bằng khoản chuyển khoản
- **THEN** đơn hoàn thành với hai dòng thanh toán

### Requirement: Thông báo tự động có chữ ký
Đường dẫn nhận thông báo MUST từ chối khi chữ ký HMAC-SHA256 của nội dung thô sai hoặc thiếu, và MUST tắt khi chưa đặt khóa.

#### Scenario: Báo giả
- **WHEN** gửi thông báo với chữ ký sai
- **THEN** bị từ chối và không ghi gì

### Requirement: Danh sách tiền về chưa khớp
Người có quyền `XuLy:TienVe` đang làm ở đơn vị gốc MUST xem được mọi khoản chưa gắn đơn và chưa xử lý, và đánh dấu đã xử lý kèm ghi chú. Người khác MUST NOT vào được. Khoản đã xử lý MUST NOT gắn được vào đơn.

#### Scenario: Đánh dấu đã xử lý
- **WHEN** kế toán đánh dấu một khoản đã xử lý
- **THEN** khoản rời danh sách, có người và lúc xử lý

#### Scenario: Người ở cửa hàng
- **WHEN** người không ở đơn vị gốc mở trang
- **THEN** bị từ chối
