# Điều phối đêm 24/12/2026

CON 1 "Giao diện quản trị" · CON 2 "CON 2: Backend security scaling" · CON 3 "CON 3 sửa lỗi storefront" (chỉ gọi khi có lỗi trang khách).

| Lượt | Thẻ và mục | Con, nhánh | Trạng thái | Gộp |
|---|---|---|---|---|
| 1 | KHO-08 mục 1, 2, 3 (giao diện) | CON 1, `admin-dashboards` | đã giao | – |
| 2 | KHO-09 mục 2, 3, 4 (máy chủ) | CON 2, `backend-security-scaling` | chưa giao | – |
| 3 | KHO-09 mục 1 (giao diện) | CON 1 | chưa giao | – |
| 4 | BC-11 mục 1, 2 (máy chủ) | CON 2 | chưa giao | – |
| 5 | BC-11 mục 3, 4 (giao diện) | CON 1 | chưa giao | – |
| 6 | KHO-11 mục 1, 4, 5 (máy chủ) | CON 2 | chưa giao | – |

**Bước tiếp:** chờ CON 1 báo xong, xem `git diff main...admin-dashboards`, đối chiếu thẻ, gộp, chạy `composer ci:check` và `npm run build`.
**Ghi chú:** CON 1 chưa đăng nhập Trello, nên CON TỔNG gửi nguyên văn thẻ kèm khi giao; đánh dấu và kéo thẻ để chủ làm. PHP đúng bản: `~/.config/herd/bin/php85`.
**Khi chạy lại:** đọc tệp này, `git status`, `git log -5` của main và nhánh đang dở; đã gộp mà chưa kiểm tra thì kiểm tra trước; con đang dở thì nhắn một lần "tiếp tục <mã thẻ>".
