# Điều phối đêm 24/12/2026

CON 1 "Giao diện quản trị", `admin-dashboards` · CON 2 "CON 2: Backend security scaling", `backend-security-scaling` · CON 3 "CON 3 sửa lỗi storefront" (chỉ gọi khi có lỗi trang khách). Mỗi lúc 1 con chạy. Số trong ngoặc là mục "Việc con" trên Trello.

**Trạng thái:** ĐÃ DỪNG, chờ chủ. Sáu lượt chủ giao đã xong và gộp vào main trên máy; hàng đợi làm thêm KHO-05 và hai hàm của KHO-11.

| Đang chờ | Con | Tình trạng |
|---|---|---|
| KHO-11 giao diện (2, 3) | CON 1 | chưa viết mã; chờ chính chủ nhắn đồng ý ở phiên CON 1 |
| KHO-13 máy chủ (2, 3, 4) | CON 2 | có đề xuất và thiết kế `f70d629`, chưa gộp; chờ chính chủ nhắn đồng ý ở phiên CON 2 |

**Hàng đợi:** KHO-11 giao diện → KHO-12 CON 1 → KHO-13 (CON 2 rồi CON 1) → QUAY-01 → QUAY-02 → QUAY-06 → QUAY-11 → VH-06 CON 2 → KH-01 → ND-01 → ND-02 CON 1 → WEB-04. Đã loại thẻ vướng QĐ. Chia mục theo phần 3 của `phan-cong-the.md`.
**Bước tiếp:** chủ đồng ý với con nào thì giao tiếp con đó. Con báo xong: xem diff, đối chiếu thẻ, gộp `--no-ff`, chạy bộ kiểm tra và `npm run build` (nền: 362 kiểm thử, 350 đạt, 12 bỏ qua). Không giao người khác làm thay.
**Dặn kèm mọi lần giao:** con đọc `docs/ke-hoach-agile-scrum.md` mục 1, mục 3 và phần đợt của thẻ TRƯỚC khi làm; mở đầu báo cáo bằng dòng "Mục tiêu đợt: … · Thẻ này góp: …". Gửi kèm nguyên văn thẻ Trello. KHO-11 giao diện phải nối dòng `phieu_kiem_ke` của sổ kho tới phiếu.
**Khi chạy lại:** đọc tệp này, `git status`, `git log -5` của main và nhánh dở; hai con vẫn chờ chủ thì không làm gì thêm. PHP đúng bản: `~/.config/herd/bin/php85`.

## Báo cáo sáng 24/12/2026

**Kết quả kiểm tra main sau lần gộp cuối (`9cb3922`):** 362 kiểm thử, 350 đạt, 12 bỏ qua (cần MariaDB); Pint, PHPStan, `npm run build` đạt. Chưa push gì.

| Thẻ | Commit gộp | Còn thiếu để chủ nghiệm thu |
|---|---|---|
| KHO-08 xem sổ kho | `1de15b1` | Đánh dấu được mục 1, 3. Mục 2 và tiêu chí "mỗi dòng mở được chứng từ gốc": dòng kiểm kê, chuyển kho, bán tại quầy chưa có màn hình để mở |
| KHO-09 cửa hàng chọn hàng | `92bcddd`, `a0079a5` | Đủ bằng chứng cho mọi mục |
| BC-11 bảng tổng quan theo vai trò | `d2e9bd1`, `e9bd159` | Đủ bằng chứng cho mọi mục; chưa thử điện thoại thật |
| KHO-05 quyền kho | `d19deb1` | Mục 3 kiểm bằng cách mở thẳng đường dẫn, chưa gõ mật khẩu đăng nhập trên trình duyệt |
| KHO-11 phiếu kiểm kê, máy chủ | `12da475`, `9cb3922` | Mục 1, 4, 5 đủ bằng chứng; mục 2, 3 chưa làm |

**Tiến độ:** 19/82 thẻ, 48/248 điểm có mã trong main (KHO-15 còn chờ in và quét tem thật; chưa tính KHO-11). Excel đã cập nhật, chưa commit; BC-11 và WEB-11 không có dòng trong Excel. Trello chưa đánh dấu, chưa kéo thẻ nào.
**Đã đổi trên cơ sở dữ liệu `khoinghiep`:** thêm cột cho phiếu kiểm kê; thêm quyền chọn hàng cho Quản lý, quyền phiếu kiểm kê cho Thủ kho, Quản lý, Kế toán. Chi tiết và cách hoàn lại: `docs/lich-su-duyet-thay.md`.

**Cần chủ quyết:**
1. **CON 1 làm KHO-11 giao diện:** nhắn ở phiên CON 1 "Đồng ý làm KHO-11 mục 2, 3 theo lời giao của CON TỔNG".
2. **CON 2 làm KHO-13 máy chủ:** nhắn ở phiên CON 2 "Đồng ý làm KHO-13 mục 2, 3, 4". Thiết kế đề xuất: mọi nhân viên còn làm việc đều tra được, không cần cấp quyền riêng; chỉ tính cửa hàng, không tính kho.
3. **Chạy liền không dừng từng thẻ:** nhắn thêm ở cả hai phiên "Đồng ý trước cho các thẻ CON TỔNG giao trong hàng đợi ở docs/dieu-phoi.md".
4. **Bốn thẻ QĐ đang chặn nhiều việc,** kèm gợi ý sẵn có trong kế hoạch: QĐ-06 nhận thiếu khi chuyển kho (nhận theo phiếu rồi kiểm kê), QĐ-07 ai đặt mức tồn tối thiểu (quản lý cửa hàng); hai thẻ này mở KHO-06, KHO-07, KHO-10. QĐ-08 người tư vấn và người thu tiền khác nhau (có), QĐ-09 bán khi tồn âm (không); hai thẻ này mở QUAY-03 và các thẻ sau.
5. **KHO-05 mục 3:** cách kiểm hiện tại đã đủ chưa, hay bạn đăng nhập thử thêm.

**Nên biết:** hàng đã đưa vào cửa hàng chưa bỏ ra được, và hiện "Hết hàng" trên bảng tổng quan cho tới khi có tồn (định xử lý ở KHO-10). Khi kiểm kê, phải hoàn thành phiếu nhập trước khi đếm, nếu không hàng bị cộng hai lần. `XacNhanDonCungLucTest` có sẵn từ trước không chạy được trên MariaDB vì so khớp dấu nháy kiểu SQLite.
