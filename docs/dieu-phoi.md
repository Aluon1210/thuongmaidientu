# Điều phối (bắt đầu đêm 24/12/2026)

**Đổi phân công 25/12/2026 (chủ đồng ý):** từ nay chia theo module, mỗi con làm trọn thẻ từ máy chủ đến giao diện. Ai giữ gì, thứ tự và thẻ chung: [phan-cong-the.md](phan-cong-the.md). Lệnh tạm dừng bên dưới vẫn còn, chủ chưa bảo chạy lại.

CON 1 "Giao diện quản trị", `admin-dashboards` · CON 2 "CON 2: Backend security scaling", `backend-security-scaling` · CON 3 "CON 3 sửa lỗi storefront", `storefront-progressive-loading`. Tên phiên và nhánh giữ như cũ. Mỗi con một thẻ; gộp và kiểm tra đạt rồi mới giao thẻ kế. Số trong ngoặc là mục "Việc con" trên Trello.

**TẠM DỪNG TỪ 16:00 THEO LỜI CHỦ:** không giao thẻ mới cho con nào cho đến khi chủ bảo chạy lại; cả ba con đã dừng, cả ba nhánh đã vào main hết (`1941716`). CON 1 đã kết thúc phiên lúc 16:31 theo lời chủ; chạy lại thì phải mở phiên CON 1 trước khi giao. Bản `01be92c` trên GitHub: CI đạt. Lịch tự theo dõi đã tắt. Kết quả đối soát ở cuối tệp.

**Đổi cách làm (24/12, tối):** chủ nhắn ở một phiên riêng "tự fix lại… hướng đến việc đơn giản hóa chứ không cần thắt chặt 100%". Đã sửa `ke-hoach-agile-scrum.md` mục 3.2, 3.4, 3.5, 3.7, 3.8, 5, 8 và tệp Excel. Việc cần theo: (1) thẻ kế chỉ chờ mã vào main, không chờ chủ nhận; (2) chủ nhận cả đợt một lần ở trang Increment, đợt 0, 1, 2 đã đủ mã để thử; chủ báo nhận đợt nào thì đổi các thẻ của đợt đó sang "Xong" kèm ngày xong trong Excel; (3) BC-04, BC-05, BC-06 không còn chờ QĐ-22; (4) BC-11, WEB-11 đã có dòng trong Excel, tổng 248 điểm công; (5) Trello: đã sửa ba thẻ hướng dẫn, lưu trữ thẻ QĐ-06 đến QĐ-09. Không đổi: thẻ QĐ do chủ chốt, chủ duyệt thiết kế, chỉ chủ kéo sang Increment.

**Trạng thái (24/12, 16:25):** đã gộp và kiểm tra đạt: KHO-06 `990afbf`, `cfdeaa3` (đã chạy RoleSeeder), KHO-12 `37f4930`, ND-01 `e7a25e9`, `c8e16aa`, KHO-07 `6e2532f`, `7d61422`, KHO-10 `81141ef`, `c87db8c`, QUAY-01 `15ab311`, `33799ab`, QUAY-02 máy chủ `44ace2f`, ND-02 `2129254`, ND-03 `9c9a227`, `656d6f5`, QUAY-06 máy chủ `bb2fe32` và màn hình đặt PIN `1941716`, QUAY-11 `f4c07d2`, `f887e99`, VH-06 `20fe824`, KH-01 `d74a841`, `77d6f76` (đã chạy RoleSeeder), WEB-04 `7d48d37`, `20e06e3`, ND-06 máy chủ `46166e8`, ND-05 `bd5291b` (còn thử bằng công cụ của Google khi có tên miền). KH-01, KHO-06, KHO-07, KHO-10, KHO-11, KHO-12, KHO-13, ND-02, ND-03, QUAY-01, QUAY-11, VH-06, WEB-04 đủ mọi mục.

| Đang làm | Con | Tình trạng |
|---|---|---|
| QUAY-02 mục 1, 2, 3, 5 (màn hình bán) | CON 2, **khi chạy lại** | tạm dừng; chủ chuyển từ CON 1 lúc 15:56, chưa giao, chưa viết mã; thiết kế đã duyệt, có "Thêm giữ giỏ"; tin giao soạn sẵn ở `giao-quay-02.md` trong thư mục nháp của CON TỔNG; mục 5 cần chủ thử máy quét và máy tính bảng thật |
| QUAY-06 mục 2 (hộp nhập PIN) | CON 2, **khi chạy lại** (đổi từ CON 1 ngày 25/12) | mục 1, 3, 4 xong; mục 2 chờ màn hình bán QUAY-02. ND-01 còn một việc: chủ thử xóa "Ảnh thử ND-01" ở kho ảnh, rồi CON 3 lưu trữ hồ sơ |
| ND-06 mục 1 (máy chủ), 3, 4 | CON 2 | xong, đã gộp `46166e8`; CON 2 dừng. Còn mục 1 giao diện và mục 2, đều CON 3 (đổi 25/12) |

**Hàng đợi (25/12/2026):** theo mục 2 của [phan-cong-the.md](phan-cong-the.md). Mở đầu: CON 1 làm BC-05, CON 2 làm QUAY-06 mục 2, CON 3 làm ND-06 (mục 1 giao diện và mục 2). ND-04, WEB-02 chờ chủ gửi nội dung và giấy tờ.
**Đã chốt QĐ-06 đến QĐ-09, QĐ-11, QĐ-12, QĐ-18, QĐ-20, QĐ-21, QĐ-22** (nội dung ở mục 4 của `phan-cong-the.md`); mô tả thẻ Trello còn ghi "chưa chốt" nên khi giao phải nói rõ câu trả lời. WEB-08 làm được ngay.
**QUAY-02 (24/12, tối):** chủ nhắn ở một phiên riêng "chọn một task trên trello để làm… làm xong là tự động đẩy lên git". Phiên đó làm mục 1, 2, 3 thay CON 2, trang `BanHang`; còn mục 5 chờ chủ thử máy quét và máy tính bảng thật (`openspec/changes/quay-02-man-hinh-ban/design.md`). CON 2 không làm lại thẻ này; QUAY-03 và QUAY-06 mục 2 không còn chờ màn hình bán. Phát hiện thêm: Livewire gộp các lời gọi giống hệt đang chờ, là một trong hai nguyên nhân rơi lượt quét ở phiếu nhập (`LapPhieu::quetMa`); đã sửa 24/12.

**Bước tiếp:** con nào báo xong: xem diff, đối chiếu thẻ, gộp `--no-ff`, chạy bộ kiểm tra và `npm run build` (nền: 505 kiểm thử, 486 đạt, 19 bỏ qua), **đẩy main lên git** (`git push origin main`, chủ cho phép sáng 24/12), xem CI, rồi giao thẻ kế. CI đỏ thì không giao thẻ mới, sửa hoặc quay lui trước. Chỉ CON TỔNG đẩy, chỉ nhánh main, không ép ghi đè, không triển khai lên máy chủ. Kho trên mạng công khai (chủ chọn giữ vậy): quét thông tin riêng trước mỗi lần đẩy.
**Dặn kèm mọi lần giao:** đưa nhánh lên main mới nhất; trước khi báo xong gộp main vào nhánh lần nữa rồi mới chạy ci:check; đọc `docs/ke-hoach-agile-scrum.md` mục 1, mục 3 và phần đợt của thẻ TRƯỚC khi làm; mở đầu báo cáo bằng dòng "Mục tiêu đợt: … · Thẻ này góp: …". Gửi kèm nguyên văn thẻ Trello và nguyên văn lời ủy quyền của chủ. **Ghi tên lên Trello** (chủ dặn 24/12): lúc giao thì gắn nhãn "CON n đang làm" và bình luận mục đang làm, giờ nhận, nhánh; gộp xong thì gỡ nhãn, bình luận mã commit và phần còn lại dành cho con nào. **Kéo cột** cùng lúc: giao thì sang Đang làm; đủ mọi mục trong main thì sang Chờ nghiệm thu; còn phần của con khác thì để ở Đang làm. Chỉ chủ kéo sang Increment. Con nào cũng đọc nhãn và bình luận trước khi làm; thấy nhãn của con khác thì không làm thẻ đó.
**Lời duyệt:** CON 2 nhận thẻ là làm luôn (chủ nhắn ở phiên CON 2: "TỰ ĐỘNG LÀM CHO TÔI"). CON 3 cũng vậy (chủ nhắn ở phiên CON 3: "làm tiếp các đầu việc khác trong Agile + Trello"). CON 1 chưa có lời này, vẫn hỏi chủ từng thẻ. Chủ nhắn ở phiên CON TỔNG 24/12: "theo dõi trello và agile scrum cho tôi , con nào xong thì tự động giao thêm việc hoặc tạo phiên làm viẹc mới mà không cần tôi duyệt": con nào rảnh thì giao ngay thẻ kế; chỉ mở phiên mới khi một con hỏng hoặc không liên lạc được, và hai phiên không bao giờ dùng chung một thư mục.
**Khi chạy lại:** lịch tự theo dõi 30 phút đã tắt lúc 16:00 theo lời chủ; chủ bảo chạy lại thì đặt lại (`CronCreate`). Đọc tệp này, `git status`, `git log -5` của main và nhánh dở. Con vẫn đòi chính chủ đồng ý thì không ép, báo chủ. PHP đúng bản: `~/.config/herd/bin/php85`.

## Báo cáo sáng 24/12/2026

**Kết quả kiểm tra main sau lần gộp cuối (`9cb3922`):** 362 kiểm thử, 350 đạt, 12 bỏ qua (cần MariaDB); Pint, PHPStan, `npm run build` đạt. Từ 10:02 đẩy lên git sau mỗi thẻ.

| Thẻ | Commit gộp | Còn thiếu để chủ nghiệm thu |
|---|---|---|
| KHO-08 xem sổ kho | `1de15b1` | Đánh dấu được mục 1, 3. Mục 2 và tiêu chí "mỗi dòng mở được chứng từ gốc": dòng kiểm kê, chuyển kho, bán tại quầy chưa có màn hình để mở |
| KHO-09 cửa hàng chọn hàng | `92bcddd`, `a0079a5` | Đủ bằng chứng cho mọi mục |
| BC-11 bảng tổng quan theo vai trò | `d2e9bd1`, `e9bd159` | Đủ bằng chứng cho mọi mục; chưa thử điện thoại thật |
| KHO-05 quyền kho | `d19deb1` | Mục 3 kiểm bằng cách mở thẳng đường dẫn, chưa gõ mật khẩu đăng nhập trên trình duyệt |
| KHO-11 phiếu kiểm kê, máy chủ | `12da475`, `9cb3922` | Mục 1, 4, 5 đủ bằng chứng; mục 2, 3 chưa làm |

**Tiến độ (16:20):** 34/82 thẻ, 95/248 điểm công có đủ mã trong main (38%), gồm KHO-15 còn chờ in và quét tem thật, ND-05 còn chờ tên miền; chưa tính QUAY-02, QUAY-06, ND-06 đang làm dở. Đã nghiệm thu: 0. Riêng tệp Excel: 80/238 điểm chờ nghiệm thu (34%), ô "Đã xong" vẫn 0% vì chỉ tính thẻ "Xong". Mốc A: 49/59 điểm. Excel đã cập nhật đủ và đẩy lên GitHub lúc 17:01; BC-11 và WEB-11 (10 điểm) không có dòng trong Excel. Trello (16:20): 31 thẻ ở Chờ nghiệm thu, 3 ở Đang làm, KHO-15 và ND-05 ở Đang vướng; đã đánh dấu 94/466 mục, 15 thẻ cũ chưa đánh dấu mục nào (chờ chủ chọn cách cập nhật).
**Đã đổi trên cơ sở dữ liệu `khoinghiep`:** thêm cột cho phiếu kiểm kê; thêm quyền chọn hàng cho Quản lý, quyền phiếu kiểm kê cho Thủ kho, Quản lý, Kế toán. Dữ liệu thử của CON 1 còn trong đó: bài nháp #1, "Ảnh thử ND-01", hai chuyên mục "Thử ND-02" gắn bài nháp #1. Chi tiết và cách hoàn lại: `docs/lich-su-duyet-thay.md`.

**Cần chủ quyết:**
1. **CON 1 làm KHO-11 giao diện:** chủ đã đồng ý ở phiên CON 1 sáng 24/12.
2. **CON 2 làm KHO-13 máy chủ:** chủ đã đồng ý ở phiên CON 2 sáng 24/12, chốt "chỉ cửa hàng, không tính kho, không thêm quyền".
3. **Chạy liền không dừng từng thẻ:** nhắn thêm ở cả hai phiên "Đồng ý trước cho các thẻ CON TỔNG giao trong hàng đợi ở docs/dieu-phoi.md".
4. **QĐ-06, QĐ-07, QĐ-08, QĐ-09:** chủ đã chốt cả bốn theo gợi ý, sáng 24/12.
5. **KHO-05 mục 3:** cách kiểm hiện tại đã đủ chưa, hay bạn đăng nhập thử thêm.
6. **Ai được thấy giá vốn:** chưa có quyền riêng. Thủ kho đang thấy giá vốn ở Sổ kho và giá nhập trên phiếu nhập; màn hình chuyển kho sẽ không hiện. Giữ vậy hay ẩn với Thủ kho?
7. **Quên đóng ca:** ca hôm trước vẫn mở và vẫn bán được. Có cần quản lý đóng hộ, hay tự đóng cuối ngày không? Quyết trước QUAY-12.

**Nên biết:** ở trang Hồ sơ, mục "Bảng điều khiển" dẫn về `/dashboard` chứ không về trang quản trị (có từ trước, chưa có thẻ). màn hình Vai trò hiện thừa vài ô quyền khách hàng như "Tạo khách hàng"; bật lên cũng không có tác dụng (KH-01). nút chọn đơn vị ở đầu trang quản trị xuống nhiều dòng trên màn hình rộng 375 (CON 3 thấy khi làm QUAY-11, chưa có thẻ). hàng đã đưa vào cửa hàng chưa bỏ ra được, và hiện "Hết hàng" trên bảng tổng quan cho tới khi có tồn (định xử lý ở KHO-10). Khi kiểm kê, phải hoàn thành phiếu nhập trước khi đếm, nếu không hàng bị cộng hai lần. `XacNhanDonCungLucTest` có sẵn từ trước không chạy được trên MariaDB vì so khớp dấu nháy kiểu SQLite.

## Đối soát 16:05 ngày 24/12/2026

**Vì sao tiến độ đứng yên:** ô "Đã xong" của Excel chỉ cộng thẻ ở trạng thái "Xong". Theo kế hoạch mục 3.5, chỉ chủ nhận thì thẻ mới "Xong", mà chủ chưa nhận thẻ nào. Mã thì đã có: 77/238 điểm trong Excel đang ở "Chờ nghiệm thu".

| Chỗ lệch | Số liệu | Do đâu |
|---|---|---|
| Danh sách việc trên Trello chưa đánh dấu | 30 thẻ Chờ nghiệm thu có 183 mục, mới đánh dấu 83 (tính lúc 16:05; từ WEB-04 trở đi đã đánh dấu ngay khi gộp). 15 thẻ chưa có dấu nào: KHO-06, 07, 09, 10, 11, 12, 13, BC-11, QUAY-01, QUAY-11, VH-06, KH-01, ND-01, 02, 03; KHO-05, KHO-08 còn thiếu vài mục | CON TỔNG gộp và kéo cột nhưng không đánh dấu |
| NM-01 | Excel và Trello: Chờ nghiệm thu; Trello 2/8 mục, ba mục việc con không kiểm lại được nên để trống | Đã đồng bộ tối 24/12 |
| BC-11, WEB-11 (10 điểm) | Có trên Trello và trong main, không có dòng trong Excel | Thẻ thêm sau khi lập Excel |
| GitHub | Đã đẩy hết lúc 16:30: main, ba nhánh của các con và tệp Excel | Chủ đồng ý 7 số mẫu; các lần sau vẫn quét trước khi đẩy |

**Thẻ ở Chờ nghiệm thu nhưng còn điều phải biết khi nhận:** QUAY-01 chặn bán khi chưa mở ca mới kiểm ở máy chủ, chưa có màn hình bán để thử. KHO-08 chưa mở được đơn bán tại quầy vì chưa có màn hình đó. KHO-12 chuông chỉ kêu khi máy chủ bật lịch chạy. KHO-13 cửa hàng mẫu chưa có địa chỉ, điện thoại. KHO-05 chưa đăng nhập bằng mật khẩu từng vai trò trên trình duyệt. KHO-11, QUAY-11 chưa thử máy quét thật.

**Đã khớp:** không còn thay đổi cơ sở dữ liệu nào chưa chạy; cả ba nhánh đã vào main hết; trạng thái cả 82 thẻ giữa Excel và Trello giống nhau (đối chiếu tối 24/12).
