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

### Requirement: Trang xem sổ kho

Trang quản trị MUST có trang chỉ đọc liệt kê sổ kho trong phạm vi người xem, lọc được theo cửa hàng hoặc kho, sản phẩm và khoảng ngày theo giờ Việt Nam.

#### Scenario: Lọc

- **WHEN** người xem chọn một cửa hàng, một sản phẩm và một khoảng ngày
- **THEN** chỉ còn các dòng khớp cả ba điều kiện

#### Scenario: Khác cửa hàng

- **WHEN** quản lý cửa hàng A01 mở trang
- **THEN** không thấy dòng của B01

#### Scenario: Không có quyền

- **WHEN** người không có quyền mở trang
- **THEN** bị từ chối

### Requirement: Mở chứng từ gốc

Mỗi dòng sổ kho của chứng từ đã có màn hình MUST mở được chứng từ đó khi người xem có quyền xem chứng từ.

#### Scenario: Có quyền xem chứng từ

- **WHEN** dòng đến từ phiếu nhập hoặc đơn trực tuyến mà người xem được xem
- **THEN** tên chứng từ trên dòng là liên kết mở đúng chứng từ

#### Scenario: Không mở được

- **WHEN** loại chứng từ chưa có màn hình hoặc người xem không có quyền xem chứng từ
- **THEN** dòng chỉ hiện chữ, không có liên kết

### Requirement: Cảnh báo tồn lệch

Trang sổ kho MUST hiện cảnh báo kèm danh sách mặt hàng khi số tồn khác tổng sổ kho trong phạm vi, và không hiện khi khớp.

#### Scenario: Lệch

- **WHEN** một dòng tồn bị sửa mà không ghi sổ
- **THEN** trang hiện cảnh báo với nơi, mặt hàng, tồn trên máy, tổng sổ kho

#### Scenario: Khớp

- **WHEN** không có cặp nào lệch
- **THEN** không có cảnh báo
