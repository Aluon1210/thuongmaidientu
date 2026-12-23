# cong-no-nha-cung-cap Specification

## Purpose

Theo dõi số tiền còn nợ nhà cung cấp từ phiếu nhập và phiếu chi.

## Requirements

### Requirement: Công nợ tính từ chứng từ

Công nợ của một nhà cung cấp MUST bằng tổng tiền (gồm thuế) các phiếu nhập hoàn thành trừ tổng phiếu chi, toàn công ty, không lưu số dư.

#### Scenario: Trả một phần rồi trả hết

- **WHEN** có hai phiếu hoàn thành 30 và 20 triệu, đã chi 35 triệu
- **THEN** còn nợ 15 triệu; chi thêm 15 triệu thì hết nợ

#### Scenario: Phiếu chưa hoàn thành

- **WHEN** phiếu là bản nháp, chờ duyệt hoặc đã hủy
- **THEN** không tính vào công nợ

### Requirement: Không chi quá số nợ

Phiếu chi MUST NOT lớn hơn số còn nợ tại lúc ghi, kể cả khi nhiều người ghi cùng lúc. Gửi lặp cùng một phiếu chi trong 10 giây MUST chỉ ghi một lần.

#### Scenario: Chi quá nợ

- **WHEN** chi nhiều hơn số còn nợ
- **THEN** bị từ chối, không ghi gì

#### Scenario: Hai người cùng chi

- **WHEN** hai yêu cầu cùng chi hết số nợ chạy cùng lúc
- **THEN** chỉ một phiếu chi được ghi

### Requirement: Chỉ cấp công ty xem và ghi

Xem và ghi phiếu chi MUST cần quyền tương ứng và đang làm ở đơn vị gốc; chủ luôn được. Phiếu chi MUST NOT sửa được; chỉ chủ xóa được, có ghi nhật ký. Phiếu chi MUST NOT liên quan tới két hay ca làm.

#### Scenario: Người ở cửa hàng

- **WHEN** người có quyền phiếu chi nhưng đang làm ở cửa hàng ghi phiếu chi
- **THEN** bị từ chối

#### Scenario: Chủ xóa phiếu ghi nhầm

- **WHEN** chủ xóa một phiếu chi
- **THEN** công nợ tăng lại và nhật ký ghi việc xóa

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
