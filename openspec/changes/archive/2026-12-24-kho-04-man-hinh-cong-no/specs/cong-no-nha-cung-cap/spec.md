## ADDED Requirements

### Requirement: Màn hình công nợ chỉ cho người cấp công ty

Cột còn nợ, nút và trang công nợ MUST chỉ hiện với người xem được phiếu chi.

#### Scenario: Người ở cửa hàng

- **WHEN** người đang làm ở cửa hàng mở danh sách nhà cung cấp hoặc gõ địa chỉ trang công nợ
- **THEN** không thấy số nợ, trang công nợ trả 403

### Requirement: Ghi phiếu chi trên màn hình

Trang công nợ MUST cho ghi phiếu chi và ghi rõ không lấy tiền từ két. Lỗi của máy chủ MUST được báo và giữ biểu mẫu đang điền.

#### Scenario: Trả một phần

- **WHEN** nhà cung cấp còn nợ 50 triệu và ghi chi 35 triệu
- **THEN** trang hiện còn nợ 15 triệu

#### Scenario: Chi quá nợ

- **WHEN** ghi chi nhiều hơn số còn nợ
- **THEN** màn hình báo lỗi, không có phiếu chi nào được tạo

#### Scenario: Chủ xóa phiếu ghi nhầm

- **WHEN** chủ xóa một phiếu chi trên trang công nợ
- **THEN** còn nợ tăng lại; người không phải chủ không thấy nút xóa
