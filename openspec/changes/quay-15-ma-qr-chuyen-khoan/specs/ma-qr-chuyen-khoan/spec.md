## ADDED Requirements

### Requirement: Chuỗi mã QR theo chuẩn VietQR
Hệ thống MUST tự ghép chuỗi mã QR chuyển khoản theo chuẩn VietQR 1.0 của NAPAS, gồm ngân hàng, số tài khoản công ty, số tiền, nội dung và mã kiểm CRC-16, không gọi mạng ra ngoài. MUST từ chối số tiền không dương và nội dung có ký tự ngoài chữ hoa không dấu và số.

#### Scenario: Khớp chuỗi mẫu
- **WHEN** ghép chuỗi cho tài khoản và số tiền của ví dụ trong tài liệu chuẩn
- **THEN** cấu trúc giống ví dụ và mã kiểm tính ra bằng mã kiểm tài liệu đã công bố

### Requirement: Chỉ chủ đặt tài khoản nhận tiền
Chỉ chủ doanh nghiệp MUST đổi được ngân hàng, số tài khoản và tên tài khoản nhận tiền, và mỗi lần đổi MUST có nhật ký ghi người đổi, giá trị cũ và mới. Ba ô MUST cùng có hoặc cùng trống. Màn hình bán MUST NOT có ô nhập tài khoản.

#### Scenario: Chủ đổi tài khoản
- **WHEN** chủ lưu tài khoản mới
- **THEN** mã QR sau đó chỉ vào tài khoản mới và có một dòng nhật ký

#### Scenario: Lưu mà không đổi tài khoản
- **WHEN** chủ chỉ sửa mục cài đặt khác
- **THEN** không có nhật ký đổi tài khoản

#### Scenario: Người khác được vào trang Cài đặt
- **WHEN** người không phải chủ gửi tài khoản khác lên máy chủ
- **THEN** tài khoản giữ nguyên

### Requirement: Mã QR trong hộp thu tiền
Khi có khoản chuyển khoản hợp lệ, hộp thu tiền MUST hiện mã QR, số tiền của riêng khoản đó, tài khoản nhận và nội dung chuyển khoản, tất cả do máy chủ tính. Hệ thống MUST NOT tự coi khách đã trả tiền và MUST NOT tạo đơn trước khi thu ngân bấm thu tiền.

#### Scenario: Trả nhiều cách
- **WHEN** đơn 500.000đ trả 200.000đ tiền mặt và 300.000đ chuyển khoản
- **THEN** mã QR mang số tiền 300.000đ

#### Scenario: Chưa đặt tài khoản
- **WHEN** thu ngân chọn chuyển khoản mà chưa có tài khoản nhận tiền
- **THEN** hộp thu tiền báo rõ, không có mã, và các cách trả khác vẫn thu được

#### Scenario: Số tiền không hợp lệ
- **WHEN** khoản chuyển khoản trống hoặc các khoản khác tiền mặt vượt số phải trả
- **THEN** không có mã QR

#### Scenario: Tải lại trang
- **WHEN** thu ngân tải lại trang khi giỏ còn hàng
- **THEN** nội dung chuyển khoản của giỏ giữ nguyên

#### Scenario: Bán xong
- **WHEN** đơn có khoản chuyển khoản đã lưu
- **THEN** nhật ký của đơn có nội dung chuyển khoản, và giỏ sau dùng nội dung khác
