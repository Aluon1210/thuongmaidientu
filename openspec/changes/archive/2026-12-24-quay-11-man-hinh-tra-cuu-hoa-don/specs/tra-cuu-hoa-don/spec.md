## ADDED Requirements

### Requirement: Màn hình tra cứu hóa đơn

Người có quyền "Tra cứu hóa đơn" MUST có trang quản trị một ô nhập để tra hóa đơn và hạn bảo hành. Người không có quyền MUST NOT mở được trang. Trang MUST NOT hiện danh sách khi chưa tìm, giá, giá vốn hay thông tin khách, và MUST NOT đưa từ khóa lên địa chỉ trang.

#### Scenario: Tra theo mã hóa đơn

- **WHEN** nhân viên quét mã hóa đơn đã hoàn thành
- **THEN** thấy cửa hàng bán, ngày mua, từng món và hạn bảo hành

#### Scenario: Không tìm thấy

- **WHEN** gõ thiếu, gõ số không có, hoặc mã của đơn chưa hoàn thành
- **THEN** chỉ hiện cùng một câu nhắc

#### Scenario: Thiếu quyền

- **WHEN** người không có quyền mở thẳng địa chỉ trang
- **THEN** bị từ chối
