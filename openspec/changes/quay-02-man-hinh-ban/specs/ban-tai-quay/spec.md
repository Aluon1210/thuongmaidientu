## ADDED Requirements

### Requirement: Màn hình bán gom giỏ tại quầy
Trang quản trị MUST cho người được bán quét mã liên tục không cần bấm vào ô, tìm theo tên, đổi số lượng, xóa dòng và xóa cả giỏ sau khi hỏi lại. Giá, tên, số còn và tổng MUST lấy từ máy chủ mỗi lần hiện. Giỏ MUST còn sau khi tải lại trang, và MUST NOT lộ sang người khác hoặc cửa hàng khác.

#### Scenario: Quét trùng
- **WHEN** quét hai lần cùng một mã
- **THEN** giỏ có một dòng số lượng 2

#### Scenario: Mã lạ hoặc hết hàng
- **WHEN** quét mã không bán được
- **THEN** có câu báo rõ, giỏ giữ nguyên

#### Scenario: Hàng ngừng bán khi đang trong giỏ
- **WHEN** mở lại trang sau khi mặt hàng trong giỏ đã ngừng bán
- **THEN** dòng đó ra khỏi giỏ và trang nêu tên

#### Scenario: Chưa mở ca
- **WHEN** chưa mở ca hoặc ca mở ở cửa hàng khác
- **THEN** vẫn quét được và có lời nhắc kèm liên kết sang "Ca làm"

#### Scenario: Không được bán
- **WHEN** người không có quyền bán mở trang
- **THEN** bị từ chối
