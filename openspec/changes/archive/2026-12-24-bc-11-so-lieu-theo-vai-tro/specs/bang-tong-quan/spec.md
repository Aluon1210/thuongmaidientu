## MODIFIED Requirements

### Requirement: Quyền xem

Bảng tổng quan MUST chỉ hiện và chỉ trả những khối số liệu mà quyền của phân công đang dùng cho phép, kể cả khi gọi thẳng thành phần. Số tiền (doanh thu, lãi gộp, giá trị tồn) và bảng theo chuỗi, bán chạy MUST chỉ dành cho người có quyền xem tổng quan.

#### Scenario: Thu ngân

- **WHEN** thu ngân mở trang đầu
- **THEN** chỉ thấy số đơn trực tuyến chờ xác nhận và đang giao ở nơi đang làm, không có số tiền nào

#### Scenario: Thủ kho

- **WHEN** thủ kho mở trang đầu
- **THEN** chỉ thấy danh sách hàng hết và sắp hết ở nơi đang làm, không có doanh thu, lãi gộp hay giá vốn

#### Scenario: Không có quyền

- **WHEN** người không có quyền xem tổng quan, đơn hàng hay sổ kho mở trang đầu
- **THEN** không có ô số liệu hay bảng số liệu nào

## ADDED Requirements

### Requirement: Bảng theo vai trò

Chủ doanh nghiệp và người có quyền xem tổng quan mà không xử lý đơn MUST thấy đầy đủ mọi khối. Người có quyền xem tổng quan và xử lý đơn MUST thấy mọi khối trừ so sánh giữa các chuỗi.

#### Scenario: Chủ, quản lý, kế toán

- **WHEN** chủ, quản lý cửa hàng và kế toán lần lượt mở trang đầu
- **THEN** chủ và kế toán thấy đủ mọi khối; quản lý thấy đủ trừ doanh thu theo chuỗi
