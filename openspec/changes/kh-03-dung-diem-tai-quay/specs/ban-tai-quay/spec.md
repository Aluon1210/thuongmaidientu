## ADDED Requirements

### Requirement: Dùng điểm trả tiền tại quầy

Hộp thu tiền MUST cho khách quen dùng điểm trừ vào số phải trả sau giảm giá. Máy chủ MUST trừ điểm trong cùng giao dịch bán, MUST từ chối khi số điểm không hợp lệ hoặc số phải trả khác số thu ngân đang thấy, và khi từ chối MUST NOT ghi đơn hay dòng điểm. Tiền thu, tiền vào ca và điểm tích mới MUST tính trên số sau trừ điểm.

#### Scenario: Khách dùng một phần điểm

- **Trước đó** khách có 500 điểm, mỗi điểm 100đ, giỏ 200.000đ
- **WHEN** thu ngân nhập 300 điểm và thu tiền
- **THEN** đơn có tiền trừ điểm 30.000đ, khách trả 170.000đ, khách còn 200 điểm cộng điểm tích của 170.000đ

#### Scenario: Chủ vừa đổi mức điểm

- **Trước đó** màn hình đang hiện số phải trả theo mức cũ
- **WHEN** mức điểm đổi rồi thu ngân bấm thu tiền
- **THEN** máy chủ từ chối, không ghi đơn, điểm của khách giữ nguyên
