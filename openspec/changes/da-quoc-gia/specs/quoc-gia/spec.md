## Purpose

Chia cây tổ chức theo nước để quản lý riêng nhân viên, kho, tồn, đơn và tiền của Việt Nam và của Lào, dùng lại cách giới hạn quyền theo đơn vị đang có.

## ADDED Requirements

### Requirement: Đơn vị quốc gia nằm ngay dưới doanh nghiệp

Hệ thống MUST có loại đơn vị "Quốc gia" với cha duy nhất là doanh nghiệp. Mỗi nước MUST có đúng một đơn vị quốc gia, mang một mã nước trong danh sách nước hệ thống hỗ trợ (Việt Nam `VN`, Lào `LA`). Chỉ chủ doanh nghiệp MUST được tạo, sửa hoặc xóa đơn vị quốc gia.

#### Scenario: Chủ tạo nước Lào

- **WHEN** chủ tạo đơn vị loại Quốc gia, mã nước `LA`, tên "Lào"
- **THEN** đơn vị được lưu ngay dưới doanh nghiệp

#### Scenario: Tạo trùng nước

- **Trước đó** đã có đơn vị quốc gia mã `LA`
- **WHEN** chủ tạo thêm một đơn vị quốc gia mã `LA`
- **THEN** hệ thống báo nước này đã có và không lưu

#### Scenario: Người không phải chủ

- **WHEN** quản lý chuỗi gửi yêu cầu tạo đơn vị quốc gia
- **THEN** hệ thống từ chối

### Requirement: Mọi đơn vị khác thuộc đúng một nước

Chuỗi, vùng, tỉnh, cửa hàng và kho MUST nằm dưới đúng một đơn vị quốc gia. Đơn vị cha được chọn MUST là đơn vị quốc gia hoặc một đơn vị trong cùng nước, theo quy tắc loại cha hiện có. Doanh nghiệp MUST NOT là cha trực tiếp của các loại này.

#### Scenario: Tạo chuỗi ở Lào

- **WHEN** chủ tạo chuỗi với đơn vị cha là nước Lào
- **THEN** chuỗi thuộc nước Lào

#### Scenario: Đặt chuỗi thẳng dưới doanh nghiệp

- **WHEN** người tạo gửi lên máy chủ một chuỗi có cha là doanh nghiệp
- **THEN** hệ thống báo phải chọn nước và không lưu

#### Scenario: Ô chọn đơn vị cha

- **WHEN** người tạo mở biểu mẫu cửa hàng
- **THEN** ô "Thuộc đơn vị" chỉ có các đơn vị trong phạm vi người đó, nhóm theo nước

### Requirement: Đơn vị đã có thuộc nước Việt Nam

Khi tính năng được bật, mọi đơn vị đã có (trừ doanh nghiệp) MUST được đưa vào đơn vị quốc gia Việt Nam mà không đổi quan hệ cha con giữa chúng, không đổi phân công và không đổi số liệu.

#### Scenario: Dữ liệu cũ sau khi nâng cấp

- **Trước đó** có chuỗi A với cửa hàng A01 và nhân viên đang làm ở A01
- **WHEN** hệ thống được nâng cấp
- **THEN** chuỗi A nằm dưới nước Việt Nam, A01 vẫn thuộc chuỗi A, nhân viên vẫn làm ở A01

### Requirement: Không chuyển đơn vị sang nước khác

Một đơn vị đã thuộc một nước MUST NOT được chuyển, trực tiếp hay qua đơn vị cha, sang nước khác. Muốn mở cửa hàng ở nước khác thì tạo đơn vị mới.

#### Scenario: Đổi cha sang nước khác

- **Trước đó** cửa hàng A01 thuộc chuỗi A ở Việt Nam
- **WHEN** chủ đổi đơn vị cha của A01 sang một chuỗi ở Lào
- **THEN** hệ thống báo không chuyển được sang nước khác và không đổi

#### Scenario: Đổi cha trong cùng nước

- **WHEN** chủ chuyển A01 sang chuỗi B, cùng ở Việt Nam
- **THEN** chuyển được như hiện nay

### Requirement: Phạm vi của người làm ở đơn vị quốc gia

Người đang làm tại một đơn vị quốc gia MUST thấy đơn vị đó và mọi đơn vị trong nước, cùng nhân viên, tồn, đơn và báo cáo của chúng. Người đó MUST NOT thấy hay mở thẳng đơn vị, nhân viên, chứng từ của nước khác. Phạm vi của người làm ở đơn vị khác MUST giữ nguyên trong nước của họ.

#### Scenario: Giám đốc nước Lào xem danh sách cửa hàng

- **WHEN** người làm ở đơn vị "Lào" mở danh sách đơn vị
- **THEN** chỉ thấy đơn vị ở Lào

#### Scenario: Mở thẳng cửa hàng ở Việt Nam

- **WHEN** người làm ở đơn vị "Lào" mở đường dẫn sửa cửa hàng A01 ở Việt Nam
- **THEN** hệ thống báo không tìm thấy

#### Scenario: Quản lý chuỗi không thấy nước khác

- **WHEN** quản lý chuỗi A ở Việt Nam mở danh sách nhân viên
- **THEN** không có nhân viên nào ở Lào

### Requirement: Chủ chọn nước đang xem

Chủ doanh nghiệp MUST thấy được mọi nước, và ở những màn hình tính tiền MUST xem từng nước một (xem đặc tả `tien-te`).

#### Scenario: Chủ mở danh sách đơn vị

- **WHEN** chủ mở danh sách đơn vị
- **THEN** thấy cả hai nước cùng mọi đơn vị bên dưới

### Requirement: Mô-đun chỉ chạy ở nước được bật

Hóa đơn điện tử, đối soát chuyển khoản SePay, tích và đổi điểm thành viên MUST chỉ chạy cho chứng từ của đơn vị ở nước có bật mô-đun đó, ban đầu chỉ Việt Nam. Ở nước chưa bật, màn hình MUST NOT hiện nút hay lựa chọn của mô-đun, và máy chủ MUST từ chối khi được gọi thẳng.

#### Scenario: Thu ngân ở Lào thanh toán

- **WHEN** thu ngân cửa hàng ở Lào chốt đơn
- **THEN** không có lựa chọn chuyển khoản qua SePay và không có hóa đơn điện tử được tạo

#### Scenario: Gọi thẳng xuất hóa đơn cho đơn ở Lào

- **WHEN** có yêu cầu xuất hóa đơn điện tử cho một đơn của cửa hàng ở Lào
- **THEN** hệ thống từ chối và không gửi gì đi

#### Scenario: Khách thành viên mua ở Lào

- **Trước đó** khách có 120 điểm tích ở Việt Nam
- **WHEN** khách mua ở cửa hàng Lào
- **THEN** đơn không cộng điểm, không cho đổi điểm, số dư vẫn 120 điểm

#### Scenario: Cửa hàng ở Việt Nam

- **WHEN** thu ngân cửa hàng ở Việt Nam chốt đơn
- **THEN** chuyển khoản, hóa đơn điện tử và tích điểm chạy như hiện nay
