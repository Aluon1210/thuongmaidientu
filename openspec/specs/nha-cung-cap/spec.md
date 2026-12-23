# nha-cung-cap Specification

## Purpose

Danh sách nhà cung cấp dùng chung toàn doanh nghiệp: quyền xem và sửa, tắt khi ngừng hợp tác, không xóa khi đã có chứng từ.

## Requirements

### Requirement: Quyền xem và sửa nhà cung cấp

Người có quyền xem MUST xem được danh sách nhà cung cấp dùng chung toàn doanh nghiệp. Thêm, sửa, xóa MUST cần quyền tương ứng và đang làm ở đơn vị gốc.

#### Scenario: Không có quyền xem

- **WHEN** người không có quyền mở thẳng đường dẫn màn hình nhà cung cấp
- **THEN** hệ thống từ chối

#### Scenario: Có quyền nhưng đang làm ở cửa hàng

- **WHEN** người đang làm ở một cửa hàng và có quyền sửa mở danh sách
- **THEN** xem được nhưng không thêm, sửa, xóa được

### Requirement: Quản lý danh sách nhà cung cấp

Người có quyền MUST thêm, sửa, tắt nhà cung cấp và tìm theo tên hoặc số điện thoại. Tên MUST bắt buộc.

#### Scenario: Tìm theo số điện thoại

- **WHEN** gõ một phần số điện thoại vào ô tìm
- **THEN** chỉ hiện nhà cung cấp có số khớp

#### Scenario: Chưa có nhà cung cấp

- **WHEN** mở danh sách khi chưa có bản ghi nào
- **THEN** màn hình báo chưa có nhà cung cấp

### Requirement: Không xóa nhà cung cấp đã có chứng từ

Hệ thống MUST NOT xóa nhà cung cấp đã có phiếu nhập hoặc phiếu chi, kể cả khi người thao tác là chủ.

#### Scenario: Xóa khi đã có chứng từ

- **WHEN** chủ xóa nhà cung cấp đã có phiếu chi
- **THEN** bản ghi còn nguyên và màn hình nêu lý do, gợi ý tắt thay vì xóa
