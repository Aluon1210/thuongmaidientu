# so-kho Specification

## Purpose

Xem sổ kho trong phạm vi được phép và đối soát số tồn với sổ kho.

## Requirements

### Requirement: Đối soát tồn với sổ kho

Hệ thống MUST liệt kê mọi cặp đơn vị và biến thể có số tồn khác tổng số lượng trong sổ kho, kể cả khi một bên không có dòng nào (coi là 0).

#### Scenario: Cố ý làm lệch

- **WHEN** số tồn của một biến thể bị sửa mà không ghi sổ kho
- **THEN** cặp đó xuất hiện kèm số tồn và tổng sổ kho

#### Scenario: Khớp

- **WHEN** mọi thay đổi tồn đều đi qua phiếu
- **THEN** danh sách lệch rỗng

### Requirement: Chỉ xem sổ kho trong phạm vi

Xem sổ kho và đối soát MUST cần quyền `ViewAny:BienDongKho` và chỉ gồm đơn vị trong phạm vi đang làm việc. Chủ doanh nghiệp xem được mọi đơn vị.

#### Scenario: Không có quyền

- **WHEN** người không có quyền chạy đối soát
- **THEN** bị từ chối

#### Scenario: Khác cửa hàng

- **WHEN** quản lý cửa hàng A01 xem, trong khi B01 có dòng lệch
- **THEN** không thấy dòng của B01, mở thẳng dòng sổ kho của B01 cũng bị từ chối
