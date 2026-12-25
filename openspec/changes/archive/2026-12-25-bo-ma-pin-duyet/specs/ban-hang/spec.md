## RENAMED Requirements

- FROM: `### Requirement: Hủy đơn đã thu tiền có người duyệt`
- TO: `### Requirement: Hủy đơn đã thu tiền có lý do`

## MODIFIED Requirements

### Requirement: Giảm giá và đổi điểm trên đơn

Đơn MUST lưu số tiền giảm giá trên cả đơn và số tiền trừ bằng điểm. Đơn giảm giá vượt ngưỡng MUST NOT cần người duyệt.

#### Scenario: Giảm giá vượt ngưỡng

- **Trước đó** ngưỡng giảm giá trong Cài đặt là 10%
- **WHEN** thu ngân giảm 15%
- **THEN** đơn lưu số tiền giảm, không cần người duyệt

### Requirement: Hủy đơn đã thu tiền có lý do

Khi hủy một đơn đã thu tiền, đơn MUST lưu người hủy, lý do và thời điểm hủy. Việc hủy MUST NOT cần người duyệt.

#### Scenario: Hủy đơn đã thu tiền

- **WHEN** thu ngân hủy một đơn đã thu tiền với lý do "khách đổi ý"
- **THEN** đơn ở trạng thái đã hủy, lưu người hủy, lý do và thời điểm hủy

## REMOVED Requirements

### Requirement: Mã PIN duyệt được lưu an toàn

**Reason**: Chủ bỏ mã PIN ngày 25/12/2026.
**Migration**: Cột `users.ma_pin` không còn được ghi; bỏ cột ở lần dựng lại cơ sở dữ liệu.
