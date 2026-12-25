## Why

Màn hình bán đã gom được giỏ nhưng chưa thu tiền được (thẻ QUAY-03). Tác nhân: thu ngân đã mở ca ở cửa hàng.

## What Changes

- `BanTaiQuay::hoanThanh`: ghi đơn tại quầy, trừ tồn, thu tiền mặt vào ca, ghi hạn bảo hành trong một giao dịch.
- Hộp "Thu tiền" dưới tổng tiền ở `/admin/ban-hang`.
- **Không làm:** giảm giá, trả nhiều cách, in hóa đơn, tích điểm, quyền bán riêng (QUAY-04).

Không đổi cấu trúc dữ liệu, không thêm quyền. Nghiệm thu theo mục "Xong khi" của thẻ.
