## REMOVED Requirements

### Requirement: Duyệt tại máy bằng mã PIN

**Reason**: Chủ bỏ mã PIN ngày 25/12/2026 vì làm chậm việc bán hàng.
**Migration**: Giảm giá vượt ngưỡng và hủy đơn đã thu tiền do thu ngân tự làm, có lý do và báo quản lý (QUAY-07, QUAY-08).

### Requirement: Người có quyền duyệt tự đặt mã PIN trong hồ sơ

**Reason**: Không còn việc nào dùng mã PIN.
**Migration**: Không cần; cột `users.ma_pin` để trống tới lần dựng lại cơ sở dữ liệu.
