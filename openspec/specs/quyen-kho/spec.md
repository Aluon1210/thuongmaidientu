# quyen-kho Specification

## Purpose

Quy định quyền kho mặc định của các vai trò mẫu (Quản lý, Thủ kho, Kế toán, Thu ngân) để nhập hàng, xem sổ kho và ghi phiếu chi đúng người, đúng phạm vi đơn vị.

## Requirements

### Requirement: Vai trò mẫu có quyền kho

`RoleSeeder` MUST cấp: Thủ kho lập phiếu nhập và xem nhà cung cấp, sổ kho, sản phẩm; Kế toán xem phiếu nhập, sổ kho, thêm sửa nhà cung cấp, ghi phiếu chi. Phạm vi đơn vị và điều kiện cấp công ty giữ nguyên.

#### Scenario: Nhập hàng trọn vòng

- **WHEN** Thủ kho lập phiếu vượt hạn mức, Quản lý duyệt, Kế toán ghi phiếu chi
- **THEN** cả ba bước thành công

#### Scenario: Mở thẳng đường dẫn không có quyền

- **WHEN** Thu ngân mở trang phiếu nhập hoặc nhà cung cấp
- **THEN** bị từ chối

### Requirement: Quản lý bao quyền cấp dưới

Vai trò mẫu Quản lý MUST có mọi quyền của Thủ kho và Kế toán.

#### Scenario: Bổ nhiệm

- **WHEN** Quản lý gán Thủ kho hoặc Kế toán ở đơn vị cấp dưới
- **THEN** được phép

### Requirement: Sửa vai trò không làm mất quyền

Lưu vai trò ở trang quản trị mà không đổi lựa chọn MUST giữ nguyên các quyền đang có.

#### Scenario: Lưu lại vai trò

- **WHEN** chủ mở vai trò Kế toán và bấm lưu
- **THEN** quyền phiếu chi và sổ kho còn nguyên
