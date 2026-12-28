# hoa-hong Specification

## Purpose

Ghi hoa hồng cho người bán tại quầy theo từng đơn, và điều chỉnh khi trả hàng, hủy đơn hoặc đổi người bán.

## Requirements

### Requirement: Tính hoa hồng khi đơn hoàn thành

Đơn tại quầy có người bán MUST được ghi hoa hồng theo từng dòng khi hoàn thành, tính trên tiền thực thu sau giảm giá, theo quy tắc của ngày hoàn thành.

#### Scenario: Đơn có giảm giá

- **WHEN** đơn 1.000.000đ giảm 10% hoàn thành, mức 5%
- **THEN** hoa hồng là 45.000đ

#### Scenario: Đổi quy tắc sau đó

- **WHEN** quy tắc đổi sau khi đơn đã tính
- **THEN** hoa hồng đã ghi MUST NOT thay đổi

#### Scenario: Đơn trực tuyến

- **WHEN** đơn trực tuyến hoàn thành
- **THEN** MUST NOT ghi hoa hồng

### Requirement: Trả hàng, hủy đơn và đổi người bán

Hệ thống MUST ghi dòng âm khi trả hoặc hủy và MUST chuyển hoa hồng khi đổi người bán.

#### Scenario: Trả một nửa

- **WHEN** khách trả một nửa số hàng
- **THEN** một nửa hoa hồng bị trừ vào tháng trả

#### Scenario: Hủy đơn

- **WHEN** đơn bị hủy
- **THEN** tổng hoa hồng của đơn bằng 0

#### Scenario: Đổi người bán

- **WHEN** quản lý đổi người bán
- **THEN** hoa hồng của đơn và đơn trả chuyển sang người mới

### Requirement: Tính bù đơn cũ

Lệnh `hoa-hong:tinh-bu` MUST tính đơn chưa có hoa hồng và MUST NOT cộng thêm khi chạy lại.

#### Scenario: Chạy hai lần

- **WHEN** chạy lệnh hai lần
- **THEN** số hoa hồng không đổi
