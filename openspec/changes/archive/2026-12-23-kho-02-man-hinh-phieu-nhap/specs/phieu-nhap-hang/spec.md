## ADDED Requirements

### Requirement: Lập phiếu nhập trên màn hình

Người có quyền MUST lập và sửa được bản nháp, thêm mặt hàng bằng cách quét mã hoặc tìm theo tên, và thấy tiền hàng, tiền thuế, tổng tiền trước khi lưu.

#### Scenario: Quét lại mặt hàng đã có

- **WHEN** quét mã của mặt hàng đã có trong phiếu
- **THEN** số lượng dòng đó tăng một, không thêm dòng mới

#### Scenario: Mã lạ

- **WHEN** quét mã không khớp mặt hàng đang bán nào
- **THEN** màn hình báo không tìm thấy và phiếu giữ nguyên

### Requirement: Hoàn thành từ màn hình

Nút "Hoàn thành" MUST lưu dữ liệu đang hiện, hỏi xác nhận rồi mới ghi kho. Phiếu đã hoàn thành MUST chỉ xem được.

#### Scenario: Sửa số lượng rồi hoàn thành ngay

- **WHEN** đổi số lượng trên màn hình và bấm "Hoàn thành" mà chưa bấm lưu
- **THEN** kho tăng theo số đang hiện

#### Scenario: Mở trang sửa của phiếu đã hoàn thành

- **WHEN** bất kỳ ai, kể cả chủ, mở trang sửa của phiếu đã hoàn thành
- **THEN** được chuyển sang trang xem
