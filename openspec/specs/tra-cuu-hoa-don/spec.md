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
