## Why

Bảng tổng quan chỉ báo "Sắp hết" khi mặt hàng có mức tồn tối thiểu, mà chưa có cách nào đặt mức này (thẻ KHO-10).

## What Changes

- **Tác nhân:** quản lý đặt cho cửa hàng trong phạm vi của mình (QĐ-07); chủ luôn được.
- Thêm việc đặt `ton_toi_thieu` cho nhiều mặt hàng của một cửa hàng trong một lần.
- **Không làm:** màn hình đặt mức và khối "Hết và sắp hết hàng" (CON 1), đổi cấu trúc dữ liệu.
- **Nghiệm thu:** đặt nhiều dòng một lần; số lượng và giá vốn không đổi, kể cả khi đang có đơn trừ tồn; thủ kho và người ngoài phạm vi bị từ chối.
