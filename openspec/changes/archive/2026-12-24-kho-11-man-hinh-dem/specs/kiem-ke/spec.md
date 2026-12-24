## ADDED Requirements

### Requirement: Đếm trên màn hình

Người được đếm MUST đếm được bằng máy quét hoặc gõ số, và MUST phân biệt được "chưa đếm" với "đếm được 0".

#### Scenario: Quét trùng mã

- **WHEN** quét cùng một mã hai lần
- **THEN** dòng đó có số đếm 2

#### Scenario: Mã lạ

- **WHEN** quét mã không có trong danh mục
- **THEN** màn hình báo rõ và số đã đếm giữ nguyên

#### Scenario: Người khác vừa đếm

- **WHEN** gõ số cho dòng đã bị người khác đổi
- **THEN** không ghi và yêu cầu xem lại

### Requirement: Thấy chỗ lệch trước khi gửi

Trước khi gửi, màn hình MUST liệt kê mặt hàng lệch (hệ thống, đếm được, chênh) và số mặt hàng chưa đếm, không kèm giá vốn.

#### Scenario: Gửi phiếu lệch

- **WHEN** người đếm bấm "Gửi"
- **THEN** danh sách lệch hiện ra trước khi xác nhận

### Requirement: Sổ kho mở được phiếu kiểm kê

Dòng sổ kho của phiếu kiểm kê MUST mở được phiếu khi người xem được xem phiếu đó.

#### Scenario: Ngoài quyền

- **WHEN** người xem sổ không có quyền xem phiếu
- **THEN** dòng không có liên kết
