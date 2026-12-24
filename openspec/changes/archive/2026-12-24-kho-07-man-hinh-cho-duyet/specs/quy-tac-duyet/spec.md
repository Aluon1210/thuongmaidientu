## ADDED Requirements

### Requirement: Chuông báo phiếu chờ duyệt
Khi phiếu nhập hàng, chuyển kho hoặc kiểm kê chuyển sang chờ duyệt, hệ thống MUST báo cho người duyệt được phiếu đó, trừ người lập và người sửa cuối; không có ai thì báo chủ. Gửi chuông lỗi MUST NOT làm hỏng việc lưu phiếu.

#### Scenario: Gửi phiếu cần duyệt
- **WHEN** một phiếu chuyển sang chờ duyệt
- **THEN** người duyệt nhận chuông có liên kết mở phiếu

#### Scenario: Phiếu không cần duyệt
- **WHEN** phiếu nhập trong hạn mức được hoàn thành
- **THEN** không có chuông

### Requirement: Màn hình chờ duyệt
Trang quản trị MUST có một danh sách phiếu chờ duyệt cho người có quyền duyệt, kèm số đếm, và MUST mở được từng phiếu để duyệt. Người không có quyền duyệt MUST bị từ chối.

#### Scenario: Không có quyền duyệt
- **WHEN** nhân viên không có quyền duyệt mở trang
- **THEN** bị từ chối
