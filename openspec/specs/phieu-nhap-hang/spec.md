# phieu-nhap-hang Specification

## Purpose

Nhập hàng từ nhà cung cấp bằng phiếu: tính tiền và thuế ở máy chủ, hoàn thành thì ghi kho.

## Requirements

### Requirement: Máy chủ tính tiền phiếu

Giá nhập trên phiếu MUST là giá chưa thuế GTGT. Máy chủ MUST tự tính tiền thuế theo từng nhóm thuế suất, làm tròn đến đồng, và `tong_tien` là tiền hàng cộng thuế.

#### Scenario: Hai thuế suất

- **WHEN** phiếu có 10 cái giá 100.000đ thuế 10% và 3 cái giá 15.000đ thuế 8%
- **THEN** tiền thuế là 103.600đ và tổng tiền là 1.148.600đ

### Requirement: Hoàn thành phiếu ghi kho một lần

Hoàn thành phiếu nháp MUST tăng tồn, ghi sổ kho theo giá chưa thuế, tính lại giá vốn bình quân và đổi trạng thái trong cùng một giao dịch.

#### Scenario: Giá vốn bình quân

- **WHEN** nhập 10 cái giá 100.000đ rồi 10 cái giá 120.000đ
- **THEN** tồn 20 cái, giá vốn 110.000đ

#### Scenario: Bấm hoàn thành hai lần

- **WHEN** hai yêu cầu hoàn thành cùng một phiếu chạy cùng lúc
- **THEN** tồn chỉ cộng một lần, yêu cầu sau được báo phiếu đã xử lý

### Requirement: Phiếu đã hoàn thành bị khóa

Phiếu đã hoàn thành MUST NOT sửa hay xóa được, kể cả bởi chủ doanh nghiệp.

#### Scenario: Sửa phiếu đã hoàn thành

- **WHEN** lưu lại hoặc xóa một phiếu đã hoàn thành
- **THEN** bị từ chối, tồn và phiếu không đổi

### Requirement: Quyền và phạm vi đơn vị

Lưu và hoàn thành MUST cần quyền tương ứng và đơn vị của phiếu nằm trong phạm vi đang làm việc. Chỉ cửa hàng và kho đang hoạt động nhận được hàng.

#### Scenario: Khác cửa hàng

- **WHEN** người chỉ có phạm vi A01 mở, sửa hoặc hoàn thành phiếu của B01
- **THEN** bị từ chối
