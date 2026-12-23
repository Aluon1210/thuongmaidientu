# bang-tong-quan Specification

## Purpose

Người quản lý xem tình hình bán hàng, đơn đang chờ và tồn kho của các đơn vị trong phạm vi của mình ngay trên trang đầu trang quản trị.

## Requirements

### Requirement: Số liệu theo phạm vi đơn vị

Mọi số liệu trên bảng tổng quan MUST chỉ tính đơn vị đang làm và đơn vị cấp dưới của người xem; chủ doanh nghiệp xem tất cả.

#### Scenario: Quản lý chuỗi

- **WHEN** quản lý chuỗi A mở trang đầu
- **THEN** số liệu gồm mọi cửa hàng và kho của chuỗi A, không gồm chuỗi B

#### Scenario: Chọn đơn vị ngoài phạm vi

- **WHEN** quản lý cửa hàng A01 gửi yêu cầu lọc theo cửa hàng B01
- **THEN** hệ thống MUST NOT trả số liệu của B01

### Requirement: Quyền xem

Bảng tổng quan MUST chỉ hiện cho người có quyền xem tổng quan.

#### Scenario: Không có quyền

- **WHEN** thủ kho mở trang đầu
- **THEN** không có ô số liệu hay bảng số liệu nào

### Requirement: Doanh thu, lãi gộp và số đơn theo kỳ

Doanh thu MUST là tổng tiền đơn đã hoàn thành trong kỳ theo giờ Việt Nam, đã trừ hàng trả. Lãi gộp MUST là doanh thu trừ giá vốn của hàng trong các đơn đó. Số đơn bán MUST NOT đếm đơn trả hàng.

#### Scenario: Có đơn bán và đơn trả

- **WHEN** trong kỳ có đơn hoàn thành 1.000.000đ giá vốn 600.000đ và đơn trả 200.000đ giá vốn 120.000đ
- **THEN** doanh thu là 800.000đ, lãi gộp 320.000đ, số đơn bán 1

#### Scenario: Chưa có đơn

- **WHEN** kỳ đã chọn chưa có đơn hoàn thành
- **THEN** doanh thu và lãi gộp hiện 0đ, bảng bán chạy hiện thông báo trống

### Requirement: Việc cần làm và tồn kho hiện tại

Số đơn trực tuyến chờ xác nhận, đang giao, giá trị tồn kho theo giá vốn và danh sách hàng hết hoặc sắp hết MUST phản ánh hiện tại, không phụ thuộc kỳ đã chọn.

#### Scenario: Hàng dưới mức tối thiểu

- **WHEN** một biến thể ở cửa hàng trong phạm vi còn 2 và mức tối thiểu là 3
- **THEN** nó hiện trong danh sách sắp hết kèm cửa hàng, số còn và mức tối thiểu

#### Scenario: Hàng đã hết

- **WHEN** một biến thể ở cửa hàng trong phạm vi còn 0
- **THEN** nó hiện trong danh sách với tình trạng "Hết hàng"

### Requirement: Doanh thu theo chuỗi và hàng bán chạy

Bảng tổng quan MUST liệt kê doanh thu trong kỳ của từng chuỗi có đơn vị trong phạm vi đang xem và 10 biến thể bán nhiều nhất theo số lượng đã trừ hàng trả.

#### Scenario: Chủ xem

- **WHEN** chủ doanh nghiệp mở trang đầu
- **THEN** bảng doanh thu theo chuỗi có một dòng cho mỗi chuỗi, kể cả chuỗi chưa bán được (0đ)

#### Scenario: Người không quản lý chuỗi

- **WHEN** quản lý cửa hàng mở trang đầu
- **THEN** không có bảng doanh thu theo chuỗi
