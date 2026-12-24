## Why

Quản lý cần duyệt ngay trên máy của thu ngân bằng mã PIN (thẻ QUAY-06, mục 1, 3, 4).

## What Changes

- **Tác nhân:** người có quyền duyệt (đặt PIN, nhập PIN), thu ngân (chọn người duyệt).
- Đặt, đổi PIN (chỉ lưu dạng băm); kiểm PIN, khóa tạm khi sai nhiều lần; kiểm quyền và phạm vi qua `QuyTacDuyet`.
- **Không làm:** màn hình đặt PIN và hộp nhập (CON 1), giảm giá (QUAY-07), hủy đơn (QUAY-08), đổi cấu trúc dữ liệu (cột `users.ma_pin` có sẵn).
- **Nghiệm thu:** PIN không bao giờ lộ; sai nhiều lần thì khóa tạm; chỉ người có quyền duyệt tại cửa hàng đó mới duyệt được.
