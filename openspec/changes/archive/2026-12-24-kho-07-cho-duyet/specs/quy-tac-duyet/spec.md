## ADDED Requirements

### Requirement: Danh sách phiếu chờ duyệt
Người có quyền duyệt MUST xem được trong một danh sách các phiếu nhập hàng, chuyển kho, kiểm kê đang chờ duyệt mà mình duyệt được trong phạm vi đơn vị đang làm việc. Danh sách MUST NOT chứa phiếu người đó không duyệt được hoặc không mở được, và MUST NOT có giá vốn.

#### Scenario: Trong phạm vi
- **WHEN** quản lý miền có phiếu của cửa hàng trong miền đang chờ
- **THEN** phiếu hiện trong danh sách và mở được

#### Scenario: Ngoài phạm vi, không có quyền hoặc phiếu của chính mình
- **WHEN** phiếu ở ngoài phạm vi, người xem không có quyền duyệt, hoặc là người lập (trừ chủ)
- **THEN** phiếu không hiện
