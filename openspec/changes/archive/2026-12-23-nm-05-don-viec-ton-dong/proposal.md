# Đề xuất

## Why

Thẻ NM-05 dọn việc tồn đọng của giai đoạn 1. Đơn vị đã tắt vẫn chọn được khi phân công nhân viên, quy tắc đặt đơn vị trong cây chưa có kiểm thử riêng, và `OrgUnitType` còn hai hàm không nơi nào gọi.

## What Changes

- Không gán mới được nhân viên vào đơn vị đã ngừng hoạt động, kể cả đổi vai trò tại đơn vị đó. Kiểm ở máy chủ.
- Phân công đã có tại đơn vị bị tắt được giữ nguyên; vẫn sửa được hồ sơ nhân viên đó và gỡ được dòng phân công.
- Biểu mẫu nhân viên không liệt kê đơn vị đã tắt, trừ nơi người đó đang được phân công (ghi rõ "đã ngừng hoạt động").
- Thêm kiểm thử cho quy tắc đặt đơn vị trong cây.
- Bỏ `OrgUnitType::canHaveChildren` và `OrgUnitType::allowedChildren`.

**Tác nhân:** chủ và quản lý được quyền sửa nhân viên, vào từ màn hình Nhân viên trong `/admin`.

**Phạm vi:** không đổi cấu trúc dữ liệu, không đụng trang khách, không gỡ phân công cũ.

**Tiêu chí nghiệm thu (theo thẻ):** không gán được nhân viên vào đơn vị đã ngừng hoạt động, phân công cũ giữ nguyên; có kiểm thử cho quy tắc đặt đơn vị trong cây; đã bỏ hai hàm không dùng.
