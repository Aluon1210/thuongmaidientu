# ca-lam Specification

## Purpose

Quy định việc mở ca, đóng ca tại quầy và điều kiện phải có ca đang mở mới được bán.

## Requirements

### Requirement: Mở và đóng ca
Người có quyền bán MUST mở được ca với tiền đầu ca (số nguyên từ 0) tại cửa hàng đang làm việc, và đóng ca của chính mình để lưu giờ đóng. Mỗi người MUST chỉ có một ca đang mở.

#### Scenario: Mở rồi đóng
- **WHEN** thu ngân A01 mở ca với tiền đầu ca rồi đóng
- **THEN** ca lưu cửa hàng, người, tiền đầu ca, giờ mở, giờ đóng; mở được ca mới

#### Scenario: Mở hai ca
- **WHEN** người đang có ca mở lại mở ca, kể cả từ máy khác hay cửa hàng khác
- **THEN** bị từ chối, vẫn một ca đang mở

#### Scenario: Cửa hàng không được phân công hoặc không có quyền
- **WHEN** người không có phân công ở cửa hàng, hoặc vai trò không được bán, mở ca ở đó
- **THEN** bị từ chối

### Requirement: Chỉ bán khi đã mở ca
Việc bán tại quầy MUST bị chặn khi người bán chưa mở ca, hoặc ca đang mở thuộc cửa hàng khác.

#### Scenario: Chưa mở ca
- **WHEN** người chưa mở ca yêu cầu bán
- **THEN** bị từ chối với lời nhắc mở ca
