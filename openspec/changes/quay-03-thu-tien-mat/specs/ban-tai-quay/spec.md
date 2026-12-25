## ADDED Requirements

### Requirement: Thu tiền mặt hoàn thành đơn tại quầy trong một giao dịch

Hệ thống MUST ghi đơn tại quầy hoàn thành, dòng đơn, trừ tồn, khoản tiền mặt gắn ca đang mở và hạn bảo hành trong một giao dịch. MUST từ chối khi chưa mở ca, thiếu tồn, giá đã đổi so với tổng thu ngân thấy, tiền khách đưa ít hơn tổng, hoặc người bán không có phân công ở cửa hàng.

#### Scenario: Bán thành công
- **WHEN** thu ngân đã mở ca bấm "Thu tiền" với tiền đủ
- **THEN** đơn hoàn thành, tồn giảm, tiền nằm trong ca, giỏ trống và màn hình hiện mã đơn cùng tiền thối

#### Scenario: Bị từ chối
- **WHEN** món cuối cùng vừa được máy khác bán
- **THEN** không ghi gì, giỏ giữ nguyên và hiện lý do

### Requirement: Hàng bảo hành bắt buộc số sê-ri và số điện thoại

Mỗi máy có bảo hành MUST là một dòng đơn có số sê-ri, và đơn MUST gắn khách theo số điện thoại đã chuẩn hóa.

#### Scenario: Thiếu sê-ri
- **WHEN** giỏ có máy bảo hành mà ô sê-ri trống
- **THEN** không ghi đơn và báo lỗi tại ô đó

### Requirement: Bấm thu tiền hai lần chỉ ra một đơn

Màn hình bán MUST NOT tạo hai đơn từ cùng một giỏ.

#### Scenario: Bấm lặp
- **WHEN** thu ngân bấm "Thu tiền" hai lần
- **THEN** chỉ có một đơn
