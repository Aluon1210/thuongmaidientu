## ADDED Requirements

### Requirement: Chuyển đơn trên màn hình đơn
Màn hình đơn MUST cho người xử lý được đơn chọn cửa hàng nhận khi đơn chờ xác nhận, liệt kê gần khách nhất trước và MUST NOT hiện số tồn. Người đang mở đơn đã bị chuyển đi MUST được báo và thao tác đang bấm MUST NOT thực hiện.

#### Scenario: Không cửa hàng nào nhận được
- **WHEN** mở hộp mà không cửa hàng khác còn đủ hàng trong vùng giao
- **THEN** hộp nói rõ và không có nút chuyển

#### Scenario: Chuyển xong thì mất quyền xem
- **WHEN** người chuyển không có phạm vi trên cửa hàng mới
- **THEN** về danh sách đơn kèm thông báo có tên cửa hàng mới

#### Scenario: Đơn bị người khác chuyển đi
- **WHEN** bấm xác nhận hoặc hủy trên màn hình cũ
- **THEN** báo "Đơn đã được chuyển sang cửa hàng khác." và đơn không đổi
