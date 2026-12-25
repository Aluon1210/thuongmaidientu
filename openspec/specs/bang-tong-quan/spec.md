# Bảng tổng quan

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

Bảng tổng quan MUST chỉ hiện và chỉ trả những khối số liệu mà quyền của phân công đang dùng cho phép, kể cả khi gọi thẳng thành phần. Số tiền (doanh thu, lãi gộp, giá trị tồn) và bảng theo chuỗi, bán chạy MUST chỉ dành cho người có quyền xem tổng quan.

#### Scenario: Thu ngân

- **WHEN** thu ngân mở trang đầu
- **THEN** chỉ thấy số đơn trực tuyến chờ xác nhận và đang giao ở nơi đang làm, không có số tiền nào

#### Scenario: Thủ kho

- **WHEN** thủ kho mở trang đầu
- **THEN** thấy danh sách hàng hết và sắp hết và cửa hàng chưa kiểm kê ở nơi đang làm, không có doanh thu, lãi gộp hay giá vốn

#### Scenario: Không có quyền

- **WHEN** người không có quyền xem tổng quan, đơn hàng hay sổ kho mở trang đầu
- **THEN** không có ô số liệu hay bảng số liệu nào

### Requirement: Doanh thu, lãi gộp và số đơn theo kỳ

Doanh thu MUST là tổng tiền đơn đã hoàn thành trong kỳ theo giờ Việt Nam, đã trừ hàng trả, gồm thuế. Lãi gộp MUST là doanh thu đã trừ thuế GTGT theo thuế suất từng dòng hàng lúc bán (mã `KCT`, `KKKNT` tính 0%), tiền giảm giá và tiền trừ điểm của đơn chia theo tỷ lệ tiền hàng từng dòng, rồi trừ đi giá vốn của hàng trong các đơn đó. Số đơn bán MUST NOT đếm đơn trả hàng.

#### Scenario: Có đơn bán và đơn trả

- **WHEN** trong kỳ có đơn hoàn thành 1.100.000đ (gồm thuế 10%) giá vốn 700.000đ, và đơn trả nửa đơn đó: -550.000đ (gồm thuế 10%) giá vốn -350.000đ
- **THEN** doanh thu là 550.000đ, lãi gộp 150.000đ, số đơn bán 1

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

### Requirement: Bảng theo vai trò

Chủ doanh nghiệp và người có quyền xem tổng quan mà không xử lý đơn MUST thấy đầy đủ mọi khối. Người có quyền xem tổng quan và xử lý đơn MUST thấy mọi khối trừ so sánh giữa các chuỗi. Riêng ô "Chờ duyệt" chỉ theo quyền duyệt chứng từ.

#### Scenario: Chủ, quản lý, kế toán

- **WHEN** chủ, quản lý cửa hàng và kế toán lần lượt mở trang đầu
- **THEN** chủ thấy đủ mọi khối; kế toán thấy đủ trừ ô "Chờ duyệt"; quản lý thấy đủ trừ doanh thu theo chuỗi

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
