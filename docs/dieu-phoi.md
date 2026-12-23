# Điều phối đêm 24/12/2026

CON 1 "Giao diện quản trị", `admin-dashboards` · CON 2 "CON 2: Backend security scaling", `backend-security-scaling` · CON 3 "CON 3 sửa lỗi storefront" (chỉ gọi khi có lỗi trang khách). Mỗi lúc 1 con chạy. Số trong ngoặc là mục "Việc con" trên Trello.

| Lượt | Thẻ | Con | Trạng thái | Gộp |
|---|---|---|---|---|
| 1 | KHO-08 giao diện (1, 2, 3) | CON 1 | `5698757` trả lại lần 1: gỡ quyền `BienDongKho` khai trùng ở `custom_permissions` | – |
| 2 | KHO-09 máy chủ (2, 3, 4) | CON 2 | chưa giao | – |
| 3 | KHO-09 giao diện (1) | CON 1 | chưa giao | – |
| 4 | BC-11 máy chủ (1, 2) | CON 2 | chưa giao | – |
| 5 | BC-11 giao diện (3, 4) | CON 1 | chưa giao | – |
| 6 | KHO-11 máy chủ (1, 4, 5) | CON 2 | chưa giao | – |

**Hàng đợi sau lượt 6** (chủ cho giao tự động theo Trello, 24/12; đã loại thẻ vướng QĐ): KHO-05 (3) CON 2 → KHO-11 (2, 3) CON 1 → KHO-12 CON 1 → KHO-13 → QUAY-01 → QUAY-02 → QUAY-06 → QUAY-11 → VH-06 CON 2 → KH-01 → ND-01 → ND-02 CON 1 → WEB-04. Thẻ không ghi con: CON 2 làm trước, CON 1 làm tiếp, chia mục theo phần 3 của `phan-cong-the.md`.
**Bước tiếp:** chờ CON 1 sửa lỗi trả lại của KHO-08; xem `git diff main...admin-dashboards`, đối chiếu thẻ, gộp, chạy `composer ci:check` và `npm run build` (nền: 324 kiểm thử, 316 đạt, 8 bỏ qua).
**Dặn kèm khi giao:** lượt 2 CON 2 sửa thêm "Purpose" quá ngắn của `openspec/specs/quyen-kho`; KHO-11 giao diện nối dòng `phieu_kiem_ke` của sổ kho tới phiếu (nghiệm thu KHO-08 còn thiếu).
**Ghi chú:** con chưa đăng nhập Trello thì CON TỔNG gửi nguyên văn thẻ; đánh dấu và kéo thẻ để chủ làm. PHP đúng bản: `~/.config/herd/bin/php85`.
**Khi chạy lại:** đọc tệp này, `git status`, `git log -5` của main và nhánh dở; đã gộp mà chưa kiểm tra thì kiểm tra trước; con đang dở thì nhắn một lần "tiếp tục <mã thẻ>".
