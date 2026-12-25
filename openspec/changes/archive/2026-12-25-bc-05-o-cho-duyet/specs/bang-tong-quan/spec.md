## ADDED Requirements

### Requirement: Ô phiếu chờ duyệt

Người có quyền duyệt chứng từ MUST thấy số phiếu đang chờ mình duyệt trong phạm vi đơn vị đang làm việc, bằng số dòng ở trang "Chờ duyệt", và bấm vào MUST mở trang đó. Số này MUST NOT đổi theo bộ lọc kỳ và đơn vị của bảng tổng quan. Người không có quyền duyệt MUST NOT thấy ô này.

#### Scenario: Có phiếu đang chờ

- **WHEN** quản lý có hai phiếu của cửa hàng trong phạm vi đang chờ duyệt mở trang đầu
- **THEN** ô "Chờ duyệt" hiện 2, bấm vào mở trang "Chờ duyệt" có đúng hai dòng

#### Scenario: Đổi nơi làm việc

- **WHEN** quản lý chuyển sang đơn vị khác
- **THEN** số trên ô theo đơn vị mới, vẫn bằng số dòng ở trang "Chờ duyệt"

#### Scenario: Không có phiếu

- **WHEN** không có phiếu nào chờ người xem duyệt
- **THEN** ô hiện 0

#### Scenario: Không có quyền duyệt

- **WHEN** thu ngân, thủ kho hoặc kế toán mở trang đầu
- **THEN** không có ô "Chờ duyệt"

## MODIFIED Requirements

### Requirement: Bảng theo vai trò

Chủ doanh nghiệp và người có quyền xem tổng quan mà không xử lý đơn MUST thấy đầy đủ mọi khối. Người có quyền xem tổng quan và xử lý đơn MUST thấy mọi khối trừ so sánh giữa các chuỗi. Riêng ô "Chờ duyệt" chỉ theo quyền duyệt chứng từ.

#### Scenario: Chủ, quản lý, kế toán

- **WHEN** chủ, quản lý cửa hàng và kế toán lần lượt mở trang đầu
- **THEN** chủ thấy đủ mọi khối; kế toán thấy đủ trừ ô "Chờ duyệt"; quản lý thấy đủ trừ doanh thu theo chuỗi
