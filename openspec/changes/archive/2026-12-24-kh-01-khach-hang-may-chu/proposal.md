## Why

Cần xem và sửa thông tin khách, lịch sử mua, điểm mà không lộ dữ liệu cá nhân ra ngoài phạm vi (thẻ KH-01, mục 1 và 4).

## What Changes

- **Tác nhân:** chủ, quản lý.
- Mô hình và quy tắc phân quyền cho `khach_hang`; chặn xóa khách đã có đơn hoặc có điểm; nhật ký thay đổi; truy vấn lịch sử mua và điểm cho màn hình.
- **Không làm:** màn hình (CON 1), tạo khách bằng tay, tích điểm (KH-02), hạng, đổi điểm, xuất dữ liệu, tra số khi bán (QUAY-03), đổi cấu trúc dữ liệu.
- **Nghiệm thu:** tìm theo số, xem lịch sử và điểm; khách đã có đơn thì không xóa được.
