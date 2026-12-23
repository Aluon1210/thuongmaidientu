# Điều phối đêm 24/12/2026

CON 1 "Giao diện quản trị", `admin-dashboards` · CON 2 "CON 2: Backend security scaling", `backend-security-scaling` · CON 3 "CON 3 sửa lỗi storefront" (chỉ gọi khi có lỗi trang khách). Mỗi lúc 1 con chạy. Số trong ngoặc là mục "Việc con" trên Trello.

| Lượt | Thẻ | Con | Trạng thái | Gộp |
|---|---|---|---|---|
| 1–5 | KHO-08 giao diện, KHO-09, BC-11 | 1, 2 | xong, đã gộp, kiểm tra đạt | `1de15b1`, `92bcddd`, `a0079a5`, `d2e9bd1`, `e9bd159` |
| 6 | KHO-11 máy chủ (1, 4, 5) | CON 2 | xong, đã gộp, kiểm tra đạt; CSDL chung đã thêm cột và quyền | `12da475` |
| 7 | KHO-05 (3) | CON 2 | xong, đã gộp, kiểm tra đạt | `d19deb1` |
| 8 | KHO-11 giao diện (2, 3) | CON 1 | **chờ chủ**: CON 1 chỉ nhận lời đồng ý của chính chủ ở phiên của nó; chưa viết mã | – |
| 9 | KHO-11 thêm hai hàm ghi số đếm | CON 2 | xong, đã gộp, kiểm tra đạt | `9cb3922` |
| 10 | KHO-13 máy chủ (2, 3, 4) | CON 2 | đã giao | – |

**Hàng đợi sau lượt 10** (chủ cho giao tự động theo Trello, 24/12; đã loại thẻ vướng QĐ): KHO-12 CON 1 → KHO-13 giao diện (1) CON 1 → QUAY-01 → QUAY-02 → QUAY-06 → QUAY-11 → VH-06 CON 2 → KH-01 → ND-01 → ND-02 CON 1 → WEB-04. Thẻ không ghi con: CON 2 làm trước, CON 1 làm tiếp, chia mục theo phần 3 của `phan-cong-the.md`.
**Bước tiếp:** chờ CON 2 báo xong KHO-13; xem `git diff main...backend-security-scaling`, đối chiếu thẻ, gộp, chạy bộ kiểm tra và `npm run build` (nền: 362 kiểm thử, 350 đạt, 12 bỏ qua), rồi giao CON 2 phần máy chủ QUAY-01. CON 1 giữ KHO-11 giao diện, không giao người khác; mọi thẻ của CON 1 chờ chủ nhắn đồng ý ở phiên CON 1.
**Dặn kèm mọi lần giao (chủ yêu cầu 24/12):** con đọc `docs/ke-hoach-agile-scrum.md` mục 1, mục 3 và phần đợt của thẻ TRƯỚC khi làm; mở đầu báo cáo bằng 1 dòng "Mục tiêu đợt: … · Thẻ này góp: …". Thiếu dòng đó thì hỏi lại.
**Dặn riêng:** KHO-11 giao diện nối dòng `phieu_kiem_ke` của sổ kho tới phiếu (nghiệm thu KHO-08 còn thiếu).
**Tiến độ 24/12, mã đã vào main:** 19/82 thẻ, 48/248 điểm; trong đó KHO-15 chưa trọn (KHO-05 chưa thử đăng nhập bằng trình duyệt). Excel mới ghi 16/80 thẻ, 35/238 điểm: chưa có KHO-09, còn BC-11 và WEB-11 không có dòng trong Excel; cập nhật một lần khi viết báo cáo sáng. Chủ chưa nghiệm thu thẻ nào.
**Duyệt thay chủ (từ 02:05):** kế hoạch và thiết kế của thẻ trong hàng đợi; mỗi việc ghi một dòng vào `docs/lich-su-duyet-thay.md`. Excel đã cập nhật, chưa commit. con chưa đăng nhập Trello thì CON TỔNG gửi nguyên văn thẻ; đánh dấu và kéo thẻ để chủ làm. PHP đúng bản: `~/.config/herd/bin/php85`.
**Khi chạy lại:** đọc tệp này, `git status`, `git log -5` của main và nhánh dở; đã gộp mà chưa kiểm tra thì kiểm tra trước; con đang dở thì nhắn một lần "tiếp tục <mã thẻ>".
