## MODIFIED Requirements

### Requirement: Chuông báo phiếu chờ duyệt
Khi phiếu nhập hàng, chuyển kho hoặc kiểm kê chuyển sang chờ duyệt, hệ thống MUST báo cho người duyệt được phiếu đó, trừ người lập và người sửa cuối (kiểm kê: mọi người đã ghi số đếm); không có ai thì báo chủ. Gửi chuông lỗi MUST NOT làm hỏng việc lưu phiếu.

#### Scenario: Gửi phiếu cần duyệt
- **WHEN** một phiếu chuyển sang chờ duyệt
- **THEN** người duyệt nhận chuông có liên kết mở phiếu

#### Scenario: Phiếu không cần duyệt
- **WHEN** phiếu nhập trong hạn mức được hoàn thành
- **THEN** không có chuông

