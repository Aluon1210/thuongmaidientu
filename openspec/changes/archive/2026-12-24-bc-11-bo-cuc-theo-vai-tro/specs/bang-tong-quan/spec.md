## ADDED Requirements

### Requirement: Bố cục theo việc của người xem

Trang đầu MUST xếp các khối được xem theo việc của người đó và MUST NOT để trang trống không giải thích.

#### Scenario: Quản lý

- **WHEN** quản lý mở trang đầu
- **THEN** đơn chờ đứng trước doanh thu, "Hết và sắp hết hàng" đứng trước "Bán chạy"

#### Scenario: Chủ và kế toán

- **WHEN** chủ hoặc kế toán mở trang đầu
- **THEN** thứ tự là tiền, theo chuỗi, bán chạy, hết và sắp hết

#### Scenario: Nhân viên

- **WHEN** thủ kho mở trang đầu
- **THEN** bảng hết và sắp hết rộng cả hàng

#### Scenario: Không có quyền nào

- **WHEN** người không được xem khối nào mở trang đầu
- **THEN** trang ghi rõ chưa có số liệu và cách để được xem
