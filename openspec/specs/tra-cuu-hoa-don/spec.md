# tra-cuu-hoa-don Specification

## Purpose

Quy định việc tra cứu hóa đơn và hạn bảo hành của đơn ở mọi cửa hàng.

## Requirements

### Requirement: Tra cứu hóa đơn và bảo hành ở mọi cửa hàng
Người có quyền "Tra cứu hóa đơn" MUST tra được đơn đã hoàn thành của mọi cửa hàng theo đúng số điện thoại khách, mã hóa đơn hoặc số sê-ri, thấy ngày mua, cửa hàng, từng món, số đã trả và hạn bảo hành. Kết quả MUST NOT có giá vốn.

#### Scenario: Ô trống hoặc gõ thiếu
- **WHEN** ô nhập trống, hoặc số gõ thiếu một ký tự
- **THEN** không có đơn nào

#### Scenario: Thiếu quyền
- **WHEN** người không có quyền tra cứu
- **THEN** bị từ chối

#### Scenario: Ngày cuối bảo hành
- **WHEN** hôm nay là ngày hết hạn của món hàng
- **THEN** món đó còn bảo hành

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
