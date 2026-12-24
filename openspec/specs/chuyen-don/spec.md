# chuyen-don Specification

## Purpose

Quy định khi nào và ai chuyển được đơn trực tuyến sang cửa hàng khác.

## Requirements

### Requirement: Chuyển đơn đang chờ xác nhận
Người xử lý được đơn MUST chuyển được đơn chờ xác nhận sang một cửa hàng đang hoạt động, đủ mọi món và trong vùng giao, và MUST NOT chuyển được đơn ở trạng thái khác. Cửa hàng mới MUST được báo và nhật ký MUST ghi cửa hàng cũ, mới, người đổi.

#### Scenario: Cửa hàng mới vừa hết hàng
- **WHEN** chuyển tới cửa hàng không còn đủ một món
- **THEN** bị từ chối và đơn ở nguyên

#### Scenario: Bấm cùng lúc với xác nhận
- **WHEN** cửa hàng cũ xác nhận đúng lúc đơn được chuyển
- **THEN** chỉ một việc thành công và tồn chỉ trừ ở một nơi

#### Scenario: Người không xử lý được đơn
- **WHEN** người ngoài phạm vi xem danh sách cửa hàng nhận hoặc chuyển đơn
- **THEN** bị từ chối
