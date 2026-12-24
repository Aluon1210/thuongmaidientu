## Why

Thu ngân phải mở ca với tiền đầu ca trước khi bán; chưa mở ca thì không bán được (thẻ QUAY-01). Bảng `ca_lam` đã có nhưng chưa có phần xử lý.

## What Changes

- **Tác nhân:** nhân viên bán hàng, tại cửa hàng đang làm việc.
- Mở ca với tiền đầu ca, đóng ca (lưu giờ đóng), mỗi người chỉ một ca đang mở.
- Chỗ kiểm "đã mở ca ở cửa hàng này" cho việc bán hàng (QUAY-03 gọi).
- **Không làm:** màn hình (CON 1), hàm bán hàng (QUAY-03), quyền bán riêng (QUAY-04), đếm két và xác nhận (QUAY-12), tiền thu hộ (QUAY-13), đổi cấu trúc dữ liệu.
- **Nghiệm thu:** hai máy cùng mở chỉ được một ca; chưa mở ca hoặc ca ở cửa hàng khác thì bị chặn bán; không được phân công ở cửa hàng thì không mở được ca.
