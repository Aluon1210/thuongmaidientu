## Khảo sát và tái dùng

- `DuLieuLonSeeder` (WEB-11) sinh 1.000 sản phẩm; thêm `DuLieuTaiSeeder` cho cửa hàng, đơn, ảnh, tồn và dùng chung chốt an toàn.
- Mục 3 của thẻ đã làm ở WEB-11 (`LocSanPham`), chỉ đo xác nhận.

## Quyết định

- Bản đo `tests/Tai/DoTaiTest.php` không thuộc bộ kiểm thử chung, chỉ đọc, chỉ chạy trên `*_do_tai`.
- Chỉ sửa hai truy vấn: số "Đã bán" (dùng chung cho trang khách) và tra cứu hóa đơn (tách `OR`).
- Ô chọn ảnh đạt ở 3.000 ảnh nên không đổi; ghi ngưỡng cần đổi vào `docs/do-tai.md`.
- MariaDB đo chạy ở container riêng vì tài khoản dự án không tạo được cơ sở dữ liệu.

## Phê duyệt

Chủ cho CON 2 tự làm ("TỰ ĐỘNG LÀM CHO TÔI"); CON TỔNG giao thẻ ngày 24/12/2026.
