## MODIFIED Requirements

### Requirement: Số liệu theo phạm vi đơn vị

Mọi số liệu trên bảng tổng quan MUST chỉ tính đơn vị đang làm và đơn vị cấp dưới của người xem; chủ doanh nghiệp xem tất cả. Số liệu tiền MUST chỉ tính một nước tại một lúc: người có phạm vi gồm nhiều nước chọn nước để xem, theo đặc tả `tien-te`.

#### Scenario: Quản lý chuỗi

- **WHEN** quản lý chuỗi A mở trang đầu
- **THEN** số liệu gồm mọi cửa hàng và kho của chuỗi A, không gồm chuỗi B

#### Scenario: Chọn đơn vị ngoài phạm vi

- **WHEN** quản lý cửa hàng A01 gửi yêu cầu lọc theo cửa hàng B01
- **THEN** hệ thống MUST NOT trả số liệu của B01

#### Scenario: Chủ xem Lào

- **WHEN** chủ chọn Lào ở bảng tổng quan
- **THEN** doanh thu, lãi gộp, giá trị tồn, doanh thu theo chuỗi và hàng bán chạy chỉ gồm đơn vị ở Lào, hiện bằng kíp

#### Scenario: Hai nước chưa có số liệu

- **WHEN** chủ chọn một nước chưa có đơn hoàn thành nào
- **THEN** các ô tiền hiện 0 kèm ký hiệu tiền của nước đó, bảng bán chạy hiện thông báo trống
