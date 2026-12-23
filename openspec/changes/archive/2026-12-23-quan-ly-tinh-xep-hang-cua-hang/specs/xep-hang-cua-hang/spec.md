# Thay đổi đặc tả

## Purpose

Cho người quản lý biết cửa hàng nào bán tốt nhất trong phạm vi của mình.

## ADDED Requirements

### Requirement: Xếp hạng theo doanh thu

Trang xếp hạng MUST liệt kê các cửa hàng trong phạm vi người xem, xếp theo doanh thu giảm dần, kèm số đơn. Doanh thu là tổng tiền các đơn hoàn thành có thời điểm hoàn thành trong kỳ (giờ Việt Nam); đơn trả hàng làm giảm doanh thu. Kỳ mặc định là tháng này.

#### Scenario: Có đơn trả hàng

- **WHEN** cửa hàng có đơn hoàn thành 10 triệu và đơn trả hàng âm 2 triệu trong tháng
- **THEN** doanh thu là 8 triệu và số đơn là 1

#### Scenario: Đơn chưa hoàn thành

- **WHEN** đơn đang chờ xác nhận hoặc đã hủy
- **THEN** đơn không được tính

#### Scenario: Cửa hàng chưa bán được

- **WHEN** cửa hàng không có đơn hoàn thành trong kỳ
- **THEN** cửa hàng vẫn hiện với doanh thu 0

### Requirement: Quyền xem xếp hạng

Chỉ người có quyền xem trang xếp hạng MUST mở được trang; dữ liệu MUST giới hạn trong phạm vi đơn vị của họ.

#### Scenario: Quản lý tỉnh

- **WHEN** quản lý tỉnh mở trang xếp hạng
- **THEN** chỉ thấy cửa hàng trong tỉnh mình, kèm tên chuỗi

#### Scenario: Thu ngân

- **WHEN** thu ngân mở đường dẫn trang xếp hạng
- **THEN** hệ thống từ chối
