# Thiết kế

## Bối cảnh

Lý do và phạm vi xem `proposal.md`. Khảo sát ngày 31/12/2026 bằng cách đọc thẳng mã tại `ea02a43` (kho mã không có `.codegraph/`).

**Đơn đã mua**

- `DonCuaKhach::truyVan()` là ranh giới quyền của mọi trang khách: đơn trên trang web do tài khoản đặt, cộng mọi đơn của khách hàng gắn `tai_khoan_id` (số điện thoại đã xác minh). Đơn nhân viên lập ở quầy không tính cho nhân viên.
- Đơn trả là một đơn riêng có `don_goc_id`, số tiền âm; dòng trả trỏ về dòng đã bán bằng `dong_goc_id`. `TraCuuHoaDon::mon()` đã có cách cộng số lượng đã trả.
- Ảnh món lấy theo thứ tự ảnh của phiên bản, rồi ảnh đại diện của sản phẩm (`DonCuaKhach::mon()`). Sản phẩm không có đơn vị tính.
- Điểm hiện có: `KhachHang::diem()`. Giá trị một điểm: `BusinessSettings::loyalty_point_value`.

**Giỏ hàng và đặt hàng**

- `GioHang` lưu trong phiên đăng nhập dạng `[bien_the_id => so_luong]`, `chiTiet()` tính giá để hiện. `DatHang::tao()` đọc lại giá từ cơ sở dữ liệu và từ chối nếu tổng khác `tongDaXem`, chạy trong một giao dịch cơ sở dữ liệu và có khóa `dat-hang:{id}`.
- `TrangMuaHang::themBienThe()` đã kiểm tra đủ: trang web đang nhận đơn, món còn bán, giỏ đầy, có giá ở nước đang chọn.
- `TraHang::lap()` hoàn tiền theo tỷ lệ `tong_tien / tien_hang` của đơn gốc. Hóa đơn, điểm, hoa hồng và báo cáo đọc `don_gia` của dòng hoặc `tong_tien` của đơn.

**Quy tắc đang có**

- `docs/nghiep-vu.md` mục 6.3 và 14, `docs/ca-su-dung.md` UC-406, `docs/ke-hoach-agile-scrum.md` mục "Cố ý không làm": không có chương trình khuyến mãi, không giảm từng dòng. `tham-khao/README.md` bỏ mã giảm giá, đồng hồ đếm ngược, vòng quay, và để trang trí theo mùa "làm sau nếu cần". Phần 2 trái với các quy tắc này nên phải được chủ duyệt riêng.
- Giảm giá quá 20% hoặc quá 500.000 ₫ ở quầy cần người duyệt (`nguong-duyet`).
- Trang web chỉ hiện nút mua khi `nhan_don_truc_tuyen` bật. Mô-đun bật theo nước ở `config/quoc-gia.php`. Trang mới mặc định không cho máy tìm kiếm lập chỉ mục (`ChanLapChiMuc`).
- Trang bán hàng chưa chạy trên máy chủ thật (`docs/khoi-chay-du-an.md`, chờ QĐ-17).

## Mục tiêu và ngoài phạm vi

**Mục tiêu:** đúng câu chuyện chủ tả, đẹp trước hết trên điện thoại cầm dọc; số liệu khớp trang "Đơn hàng đã mua"; tiền của món quà đúng ở mọi chứng từ; phần 1 dùng được ngay cả khi phần 2 chưa được duyệt.

**Ngoài phạm vi:** một hệ thống khuyến mãi dùng chung. Cảnh vẽ và chữ viết tay gắn với năm 2026, sang năm phải vẽ lại, nên không làm phần tự đổi năm.

## Quyết định

1. **Mùa nằm trong cấu hình.** `config/tong-ket-nam.php` có `nam` (2026), `tu` (2026-12-31), `den` (2027-02-05). Menu, trang và hạn dùng quà cùng đọc một chỗ, tính theo giờ Việt Nam.
2. **Trang mở cho mọi người, số liệu chỉ cho người đã đăng nhập.** Đường dẫn công khai `/tong-ket-nam`. Người chưa đăng nhập vẫn xem được sảnh và sân khấu.
   *Phương án bỏ:* bắt đăng nhập trước. Khách bấm menu mà gặp ngay biểu mẫu đăng nhập thì mất hẳn cảnh mở cửa.
3. **Máy chủ tính, trình duyệt chỉ vẽ.** `TongKetNam::cua(User)` trả sẵn số liệu từng năm. Cách tính nằm ở một chỗ và có kiểm thử PHP.
4. **Hàng trả trừ vào đơn gốc.** Với mỗi đơn gốc đã hoàn thành: tiền còn lại bằng `tong_tien` của đơn cộng `tong_tien` âm của các đơn trả; số lượng còn lại bằng số đã bán trừ số đã trả. Tháng là tháng hoàn thành đơn gốc, nên không tháng nào âm.
5. **Câu của Heo dùng số điểm đang có,** không dùng số điểm tích trong năm. Khách có thể đã đổi điểm, nói "đổi được X đồng" theo số tích là sai.
6. **Giá quà ghi vào đơn giá của dòng hàng,** không ghi vào `tien_giam_gia` của đơn. `DatHang` tách món quà thành một dòng một chiếc, `don_gia` là giá quà, `ten_hang` thêm "(quà năm mới, giảm 50%)"; số còn lại ở dòng giá thường. Trả hàng, hóa đơn, điểm, hoa hồng, báo cáo và thư báo đơn đúng mà không phải sửa.
   *Phương án bỏ:* ghi vào `tien_giam_gia`. Ví dụ đơn có món quà 500.000 ₫ bán 250.000 ₫ và một món 5.000.000 ₫: khách trả riêng món quà sẽ được hoàn khoảng 477.000 ₫ thay vì 250.000 ₫.
7. **Giỏ hàng giữ nguyên cấu trúc.** Phiên bản nào là quà chưa dùng của khách thì một chiếc trong giỏ tự tính giá quà. `GioHang::chiTiet()` và `DatHang::tao()` cùng gọi `QuaNamMoi`, nên giá hiện ra và giá đặt không lệch nhau.
8. **Giá quà tính từ giá hiện tại, không lưu lúc mở hộp.** Luôn đúng một nửa, và theo đúng quy tắc sẵn có là giá đọc lại lúc đặt. Giá đổi thì khách thấy tổng mới và phải bấm lại.
9. **Đơn hỏng thì quà tự dùng lại được.** Món quà là "đã dùng" khi `don_hang_id` trỏ tới đơn không thuộc `da_huy`, `giao_that_bai`, `het_han`. Nhờ vậy không phải sửa ba luồng hủy đơn, giao không thành và hết hạn trả tiền.
10. **Tắt công tắc không thu lại quà đã mở.** Thẻ đã ghi ngày hết hạn cho khách nên phải giữ lời. Muốn dừng ngay mọi thứ thì tắt "Nhận đơn trên trang web".
11. **Không qua duyệt từng đơn.** Chủ bật công tắc và đặt khoảng giá tức là đã duyệt trước. Quy tắc duyệt giảm giá ở quầy giữ nguyên.
12. **Tiết mục sau rèm ghép hình bằng WebGL, tự viết.** Sân khấu, rèm, linh thú, chữ và thẻ món được vẽ sẵn thành ảnh trong lúc khách đi qua sảnh. Khi kéo rèm, một chương trình vẽ nhỏ ghép các ảnh đó theo nhịp: giật khung hình, lệch màu, xé dải, nhòe khi lao vào. Kịch bản là một bảng theo số thứ tự nhịp. Khung cuối trùng với kệ hàng thật trên trang nên không thấy chỗ nối.
    *Phương án bỏ:* chỉ dùng CSS, vì muốn lệch màu và xé hình cả khung thì phải nhân bản nhiều lớp trang, nặng cho điện thoại; video dựng sẵn, vì không có món và số tiền của từng khách; thư viện ngoài, vì phần tự viết chỉ khoảng 21 KB sau khi nén.
13. **Nhịp 112 một phút để giữ mức chớp trong ngưỡng.** Loại video này thường chớp dày, có thể gây hại cho người nhạy với ánh sáng nhấp nháy. Nhịp 112 và nền các cảnh có độ sáng gần nhau giữ mỗi vùng chớp không quá ba lần một giây, theo ngưỡng [WCAG 2.3.1](https://www.w3.org/WAI/WCAG22/Understanding/three-flashes-or-below-threshold.html). Muốn nhanh hơn hoặc thêm nháy trắng thì phải đo lại.
14. **Tiếng trống tạo bằng mã ngay trên máy khách.** Không có tệp nhạc nào nên không vướng bản quyền và không phải tải. Chỉ phát sau khi khách tự bấm. Điện thoại đang gạt im lặng thì không có tiếng, trang không tìm cách vượt qua.
15. **Nút mở rèm chờ hình sẵn sàng, tối đa 6 giây.** Quá 6 giây hoặc máy không vẽ được thì rèm mở kiểu thường, khách không bao giờ bị kẹt.

## Luồng dữ liệu và hợp đồng

| Điểm vào | Ai gọi | Thành công | Từ chối |
|---|---|---|---|
| `GET /tong-ket-nam` | mục "Recap 2026" ở đầu trang | trang Recap; đã đăng nhập thì kèm số liệu của chính khách | ngoài mùa: 404 |
| `moHop(int $hop)` trên trang Recap | hộp quà | ghi một dòng `qua_nam_moi`, trả thẻ quà; hộp đã mở thì trả lại món cũ | hộp ngoài 1 đến 3, chưa đăng nhập, không đủ điều kiện, hết món phù hợp: báo một câu, không ghi gì |
| `themBienThe(int $id)` (có sẵn) | nút trên thẻ quà | món vào giỏ | các lý do sẵn có |
| `DatHang::handle()` | trang giỏ hàng | không đổi tham số; ghi `don_hang_id`, `tien_giam` cho món quà trong cùng giao dịch | tổng khác lúc khách xem: không tạo đơn |

`moHop` chỉ nhận số thứ tự hộp, không nhận mã sản phẩm. Bốc trong giao dịch có khóa: lấy tối đa 20 phiên bản ngẫu nhiên từ `DanhMucWeb::bienTheDangBan()` theo khoảng giá, có tồn ở cửa hàng trong bán kính giao, bỏ các sản phẩm đã bốc, lọc hàng đang giữ bằng `GiuHang::conHang()`, rồi lấy món đầu tiên.

**Bảng mới `qua_nam_moi`** (một tệp thay đổi cơ sở dữ liệu mới, chỉ thêm, quay lui là bỏ bảng):

| Cột | Ghi chú |
|---|---|
| `nam` | năm tổng kết, 2026 |
| `tai_khoan_id` | trỏ `users`, tự để trống khi tài khoản bị xóa, như các cột `tai_khoan_id` khác |
| `so_hop` | 1, 2 hoặc 3 |
| `bien_the_id` | trỏ `bien_the`, xóa theo: sản phẩm bị xóa thì hộp mở lại được |
| `don_hang_id` | trỏ `don_hang`, cho phép trống |
| `tien_giam` | số tiền đã bớt, ghi cùng lúc với `don_hang_id` |
| `created_at`, `updated_at` | |

Không trùng `(nam, tai_khoan_id, so_hop)` và `(nam, tai_khoan_id, bien_the_id)`. Khóa thứ nhất cũng là chỉ mục cho truy vấn quà của một khách.

**Cài đặt mới** trong `BusinessSettings`: `qua_nam_moi` (tắt), `qua_nam_moi_gia_tu` (50.000), `qua_nam_moi_gia_den` (500.000).

## Giao diện

**Bản mẫu chạy được:** `tham-khao/giao-dien-mau/recap-2026/` (HTML, CSS, JavaScript, không dùng thư viện). Phải mở qua máy chủ tĩnh, ví dụ `php -S 127.0.0.1:8123 -t tham-khao/giao-dien-mau` rồi vào `/recap-2026/`. Tên hàng, giá và đơn trong đó là số liệu mẫu. Nét chữ lời cảm ơn tách từ phông Water Brush (giấy phép SIL OFL 1.1) bằng `cong-cu/tao-net-chu.py`.

**Kỹ năng đã gọi:** `thiet-ke-chuc-nang` (khảo sát và luồng), `frontend-design:frontend-design` (tạo hình), `dataviz` (biểu đồ, kiểm màu), `anthropic-skills:artifact-emulator` (xem trong khung hiển thị thật). Bối cảnh cung đình dựng theo lời chủ tả, không tra ảnh tham khảo.

**Yêu cầu của chủ về hình:** mở cửa ra thấy hai hàng cung nhân, thay bằng mười hai linh thú; sắc xuân tươi mới, "trời xanh mây trắng nắng vàng", không phải đỏ và đen. Bản vẽ đầu tông đỏ, đen ban đêm đã bỏ và vẽ lại toàn bộ. Sau khi xem bản mẫu trên iPhone, chủ thấy đoạn kéo rèm quá đơn giản, muốn giật như video của các thần tượng trên Douyin; rèm phải mở ra rồi mới ghi "Recap 2026", có ba nhịp đếm 3, 2, 1 rồi mới tới các phần sau. Vì vậy biển trên cửa cung đổi từ "Recap 2026" thành "Cung Xuân". Kiểu giật dựng theo hiểu biết chung về loại video này, không chép video nào.

| Cảnh | Khách làm gì | Dữ liệu | Khi khác thường |
|---|---|---|---|
| Đầu trang | bấm "Recap 2026" | mùa trong cấu hình | hết mùa thì ẩn |
| Cửa cung và sảnh | xem trang tự đi, tự vuốt, dừng, hoặc bấm "Tới sân khấu" | không có | giảm chuyển động: đứng yên |
| Sân khấu | kéo dây hoặc bấm nút mở rèm | ảnh các món đã mua | chưa đăng nhập: mời đăng nhập; chưa mua: lời nhắn |
| Tiết mục sau rèm | xem khoảng 11 giây, bỏ qua, tắt tiếng, xem lại | tối đa 12 món đắt nhất, tổng tiền, số món, số đơn của `TongKetNam` | giảm chuyển động, máy không vẽ được, chưa đăng nhập, chưa mua: rèm mở kiểu thường |
| Tổng kết | đổi năm, chạm cánh diều, vuốt dây phơi các món | `TongKetNam` | thiếu dữ liệu thì bỏ câu, không hiện số 0 |
| Ba hộp quà | mở hộp, thêm vào giỏ | `QuaNamMoi` | hết món phù hợp, tạm hết hàng, đã dùng |
| Lời cảm ơn | xem viết, bấm hiện hết chữ | chữ cố định | ngôn ngữ khác: thêm bản dịch |

- **Menu trên điện thoại.** Hàng đầu của đầu trang đã kín (ngôn ngữ, nước, sáng tối, giỏ hàng, tài khoản), nên từ 860 px trở xuống mục "Recap 2026" là một dải ngang cao 44 px, nằm dưới hàng chọn nơi giao và cùng thu lại khi cuộn. Rộng hơn thì là một nút trong hàng đầu.
- **Biểu đồ.** Một màu `#e0416c`, các thanh chung một thang đo, có bảng số.
- **Thẻ quà ở trang khác.** Hoa mai, hoa đào và dấu 50% xuất thành tệp SVG, nạp qua CSS, nên trang không có quà thì không phải tải.
- **Dung lượng.** JavaScript khoảng 110 KB và CSS 8 KB sau khi nén, trong đó tiết mục khoảng 21 KB; chỉ nạp ở trang Recap. Hình của tiết mục chiếm khoảng 130 MB bộ nhớ ở độ nét iPhone và được trả lại khi khách rời trang.
- **Kịch bản tiết mục.** Nhịp 0 đến 1 rèm giật mở; 2 đến 4 "RECAP 2026"; 5, 6, 7 đếm 3, 2, 1; 8 đến 11 Ngọ và Mùi đưa món, nháy mắt; 12 đến 15 các thẻ dồn dập rồi tổng tiền cả năm; 16 đến 20 về lại sân khấu, các món xếp lên kệ.

**Đã kiểm trên bản mẫu (Chromium):** đi hết luồng từ menu tới lời cảm ơn ở 390×660, 375×553, 844×390 và 1280×780, có và không giảm chuyển động; kéo dây bằng chạm; xoay máy giữa chừng; các nút cuối màn hình bằng chạm và chuột; kệ hàng không bị che ở mười cỡ màn hình; không cuộn ngang; không có lỗi trong bảng điều khiển của trình duyệt. Sau khi thêm tiết mục, đi lại hết luồng ở 360×640, 402×757, 844×390 và 1280×720.

**Đã kiểm riêng tiết mục (Chromium, 31/12/2026):**

- Mười lăm tình huống đều đạt, trong đó có bỏ qua, tắt tiếng và nhớ lựa chọn, xem lại, xoay máy, vuốt đi, ngón tay trượt nhẹ, rời trang rồi vào lại, giảm chuyển động, không có WebGL, thanh công cụ của trình duyệt co giãn.
- Mức chớp, đo trên từng khung hình đã kết xuất ở 60 hình một giây, bảy cỡ màn hình từ 360×640 đến 1440×900: vùng chớp nhiều nhất là 3 lần một giây, bằng đúng ngưỡng.
- Hình sẵn sàng sau khoảng 8 giây kể từ lúc bấm menu, khoảng 17 giây khi giả lập máy chậm gấp bốn; khách đi hết sảnh mất khoảng 20 giây.
- Tiếng trống: các cú gõ rơi đúng nhịp, không vỡ tiếng theo số liệu của sóng âm. Chưa có người nghe.
- Trong khung xem thử, cú bấm làm trang nhích vài điểm ảnh đã đẩy khách ra khỏi sân khấu ngay lúc mở rèm. Đã sửa: ở sân khấu, trang lùi chưa quá 4% quãng đường sảnh thì vẫn coi là đang đứng tại chỗ.

**Đã kiểm trên trang của cửa hàng (Chromium, dữ liệu thử, 31/12/2026):**

- Đi từ nút "Recap 2026" tới lời cảm ơn, về cửa hàng rồi bấm lùi ở 375×667, 402×757, 844×390 và 1280×720 bằng khách có 12 đơn; ở 402×757 bằng khách chưa mua gì, khách một món, khách ba món, khách 24 món, và khách vãng lai đăng nhập giữa chừng; ở 390×844 khi máy đặt giảm chuyển động. Không tràn ngang, không có lỗi trong bảng điều khiển của trình duyệt, bấm lùi về đúng chỗ đang xem.
- Số liệu của khách thử khớp trang "Đơn hàng đã mua": 9 đơn, 89.112.000 ₫, đúng tiền từng tháng.
- Đầu trang không tràn ngang ở 320 đến 1500 px, lúc đã và chưa đăng nhập, khi trang web đang nhận đơn. Từ 861 đến 1060 px nút chỉ còn bông hoa, dưới 1280 px các mục bên phải bỏ chữ.
- Chỉ dùng bàn phím đi được từ cửa cung tới hết tiết mục. Giao diện tối: trang Recap giữ màu ngày xuân, nút trên đầu trang đọc rõ.
- Tiếng Anh: tiêu đề, câu chuyện của linh thú và lời cảm ơn đều hiện bản dịch. Tên hàng và nhãn ngắn trong biểu đồ ("27 triệu") giữ tiếng Việt.
- Ở khách một món, ba món và 12 món: tắt tiếng, bỏ qua, xem lại, cuộn đi giữa chừng đều đúng; tải lại trang vẫn nhớ đã tắt tiếng. Trang chủ không tải thêm tệp nào của trang Recap.
- Mức chớp của tiết mục, đo lại trên trang này bằng hình thật của các món: lần đầu cỡ 430×932 có chỗ chớp 4 lần một giây. Đã sửa nhịp 8 đến 16: thẻ mới không trượt xa, hàng đáp lên kệ cùng lúc, bớt rung và bớt lóe. Đo lại trọn bài ở tám cỡ từ 360×640 đến 1440×900: nhiều nhất 3 lần một giây, phần chớp cùng lúc không quá 25% trường nhìn. Thay ảnh món bằng ảnh đen hoặc đen trắng xen kẽ, là trường hợp xấu nhất, vẫn không quá 3 lần ở bốn cỡ điện thoại.
- `TongKetNamTest` có 17 kiểm thử, đạt trên cả SQLite và MariaDB 11.8. Toàn bộ kiểm thử của dự án: 1.160, đạt 1.118, bỏ qua 42, không hỏng.

**Chưa kiểm:** iPhone thật và Safari; nghe tiếng trống bằng tai; trình đọc màn hình; số liệu thật của khách; mười bốn thứ tiếng còn lại, bản dịch cần người biết tiếng rà.

## Rủi ro và đánh đổi

- **Quà bán dưới giá vốn.** Dữ liệu mẫu đặt giá vốn 70% đến 80% giá bán, nên nửa giá là lỗ. Khoảng giá 50.000 ₫ đến 500.000 ₫ giới hạn mức bớt nhiều nhất 250.000 ₫ một món, 750.000 ₫ một khách. Trang Cài đặt hiện tổng đã giảm để chủ tắt kịp.
- **Quy định khuyến mại.** Nguồn tra được ngày 31/12/2026 (chỉ đọc tóm tắt, chưa đọc được văn bản gốc vì mạng của phiên làm việc chặn trang luật): mức giảm không quá 50% giá ngay trước khuyến mại ([Luật sư Việt Nam](https://lsvn.vn/giam-gia-khuyen-mai-hang-hoa-dich-vu-khong-duoc-vuot-qua-50-gia-ban-a148560.html)); thông báo Sở Công Thương trước ít nhất 3 ngày làm việc, trừ một số trường hợp tổng giá trị dưới 100 triệu đồng ([EY](https://www.ey.com/content/dam/ey-unified-site/ey-com/vi-vn/technical/tax/documents/tax-update-january-2025-decree-amending-decree-vn-24-jan-2025.pdf)); Nghị định 239 có hiệu lực từ 26/06/2026 sửa thêm một số điều ([KPMG](https://assets.kpmg.com/content/dam/kpmgsites/vn/pdf/2026/07/decree-239-on-trade-promotion-vi.pdf.coredownload.inline.pdf)). Chưa rõ việc bốc ngẫu nhiên có bị xếp vào khuyến mại mang tính may rủi hay không. Kế toán phải xác nhận trước khi bật công tắc trên trang thật.
- **Điện thoại yếu.** Cảnh sảnh vẽ liên tục. Bản mẫu vẽ sẵn linh thú ra ảnh rồi mới ghép, và tiết mục tự giảm độ nét khi máy vẽ không kịp, nhưng chưa đo trên máy thật.
- **Ánh sáng nhấp nháy.** Mỗi vùng chớp nhiều nhất 3 lần một giây, bằng đúng ngưỡng, nên ai sửa tiết mục phải đo lại. Đã đo bằng ảnh món thử và ảnh xấu nhất, chưa đo bằng ảnh thật của mọi mặt hàng. Khách đặt máy giảm chuyển động thì không thấy tiết mục; khách khác bấm bỏ qua được bất cứ lúc nào.
- **Khách mua một đến ba món.** Kệ của bản mẫu xếp món từ góc trái trên, trông lệch. Trang của cửa hàng đã căn giữa, xem với khách một món và khách ba món.
- **Ít hàng trong khoảng giá.** Có thể không đủ ba món giao được tới nơi khách chọn. Khi đó hộp vẫn đóng và khách không mất lượt.
- **Quà đã bốc bị hết hàng.** Không đổi món khác, để tránh khách bốc lại cho tới khi ra món đắt.

## Câu hỏi cần chủ chốt

| # | Câu hỏi | Đề xuất | Nếu chọn khác |
|---|---|---|---|
| 1 | Chấp nhận ba món quà là ngoại lệ của quy tắc "không có chương trình khuyến mãi"? | Có, chỉ trên trang web và chỉ trong mùa này | Không: chỉ làm phần 1 |
| 2 | Ai được nhận quà? | Khách có ít nhất một đơn hoàn thành trước 01/01/2027 | Mọi tài khoản: dễ bị lập tài khoản ảo để lấy quà |
| 3 | Bốc món trong khoảng giá nào? | 50.000 ₫ đến 500.000 ₫ | Không đặt trần: có thể ra điện thoại hoặc máy tính nửa giá |
| 4 | Quà dùng tới ngày nào? | Hết 05/02/2027 | Ngày khác: chỉ đổi cấu hình |
| 5 | Thủ tục khuyến mại | Kế toán xác nhận trước khi bật trên trang thật | |

## Người duyệt

**Chủ duyệt ngày 31/12/2026**, trong phiên làm việc, bằng câu: "Đồng ý, gắn cả trang Recap và ba món quà". Câu này trả lời đề nghị nêu ngay trước đó, nên phạm vi được duyệt là:

- Viết cả phần 1 (trang Recap) và phần 2 (ba món quà) vào mã cửa hàng, lưu ở nhánh `claude/recap-2026` trên GitHub. **Không gộp vào `main`.**
- Câu hỏi 1: ba món quà là ngoại lệ được chấp nhận của quy tắc "không có chương trình khuyến mãi", chỉ trên trang web, chỉ trong mùa này.
- Câu hỏi 2: quà dành cho khách có ít nhất một đơn hoàn thành trước 01/01/2027.
- Câu hỏi 3: bốc món có giá gốc từ 50.000 ₫ đến 500.000 ₫, tức mỗi khách được giảm nhiều nhất 750.000 ₫.
- Câu hỏi 4: quà dùng đến hết 05/02/2027.
- Câu hỏi 5: công tắc quà để tắt cho tới khi kế toán xác nhận thủ tục khuyến mại.

**Chủ thu hẹp phạm vi tối 31/12/2026:** "Phần recap thôi". Đã làm xong mã của phần 1; phần 2 (ba món quà) để sau, trang Recap của cửa hàng chưa nhắc tới quà.

**Chủ duyệt gộp phần 1 vào `main` ngày 31/12/2026**, bằng câu: "đẩy lên main để dự án thấy được cho tôi". Phần 1 chỉ đọc đơn đã hoàn thành, không đổi cơ sở dữ liệu, giá, tồn hay điểm.

**Chủ yêu cầu làm phần 2 ngày 31/12/2026** ("Làm phần 2 đi") và trong lúc làm yêu cầu "làm xong thì cập nhật lên main cho tôi liền". Phần 2 được gộp vào `main` theo lời này, **chưa có người khác rà phần chạm tiền** (việc 7.2 còn để ngỏ).

**Đã kiểm phần 2** (trình duyệt trong ứng dụng, dữ liệu trên máy, tài khoản khách mẫu): mở đủ ba hộp ở màn rộng; ở 375 px và 768 px không tràn ngang; thêm quà vào giỏ tính đúng nửa giá; thẻ ở trang cửa hàng có hoa và giá quà. Đã sửa hai lỗi bố cục lấy từ bản mẫu: hộp lệch ở màn rộng và ba thẻ đè nhau ở máy tính bảng. Chưa đi trọn luồng đặt, hủy, đặt lại và trang Cài đặt trên trình duyệt (việc 6.1); đặt, hủy đơn chỉ kiểm bằng `QuaNamMoiTest`.

Chưa có trong phê duyệt: bật công tắc quà trên trang thật, đưa trang bán hàng lên máy chủ thật.
