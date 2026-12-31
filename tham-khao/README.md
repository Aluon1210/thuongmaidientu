# Tham khảo giao diện

Khảo sát ngày 22/12/2026 bốn trang bán lẻ (Thế Giới Di Động, CellphoneS, Hoàng Hà Mobile, Fahasa) để thiết kế trang chủ và các trang quản trị của hệ thống. Thư mục này chỉ để tham khảo, không thuộc mã chạy thật.

```
tham-khao/
├── README.md            ghi chép này
├── anh-chup/            ảnh chụp màn hình lúc khảo sát (1440×900)
└── giao-dien-mau/       giao diện tĩnh HTML + CSS + JS
    ├── index.html               trang chủ bán hàng trực tuyến
    ├── quan-tri-chu.html        trang quản trị của chủ doanh nghiệp
    ├── quan-tri-vung.html       trang quản trị của quản lý vùng (Miền Bắc)
    ├── quan-tri-cua-hang.html   trang quản trị của quản lý cửa hàng (A01)
    ├── css/  nen-tang.css (biến màu, chữ, nút) · trang-chu.css · quan-tri.css
    └── js/   bieu-tuong.js (bộ biểu tượng) · trang-chu.js · quan-tri.js (khung, biểu đồ)
```

## Cách mở

Mở thẳng `giao-dien-mau/index.html` bằng trình duyệt là xem được. Dải đen trên cùng mỗi trang có liên kết sang 3 trang còn lại; trong trang quản trị, bấm bộ chọn **Đang làm ở** cũng chuyển được giữa các vai trò. Phông chữ tải từ Google Fonts nên cần mạng; không có mạng trang vẫn chạy với phông hệ thống.

Hoặc chạy máy chủ tĩnh từ gốc dự án:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8123 -t tham-khao/giao-dien-mau
```

## Kết luận

**Trang chủ xoay quanh câu hỏi "máy này còn ở cửa hàng nào gần tôi", không xoay quanh khuyến mãi.** Bốn trang tham khảo đều dựng trang chủ bằng giờ vàng, mã giảm và giá gạch, vì đó là cách họ bán. Nghiệp vụ của mình có một giá chung và không có chương trình khuyến mãi (`docs/nghiep-vu.md` mục 4, 6.3, 14), nhưng lại có thứ họ không đưa lên trang chủ: biết chính xác cửa hàng nào còn hàng và gán đơn trực tuyến cho cửa hàng gần nhất (mục 7). Vì vậy chỗ họ dành cho giá đỏ, mình dành cho dòng "Còn ở A02 Cầu Giấy · 1,2 km".

**Ba trang quản trị dùng chung một khung, khác nhau ở việc đặt lên đầu.** Chủ xem bức tranh cả công ty theo khoảng thời gian; quản lý vùng thấy hàng chờ duyệt trước rồi mới so sánh cửa hàng; quản lý cửa hàng thấy việc của hôm nay (đơn trực tuyến chờ xác nhận, ca đang mở, hàng dưới mức tối thiểu).

## Những gì đã thấy

Chỉ ghi những điều làm thay đổi thiết kế. "Đo" là đọc bằng `getComputedStyle` trên trang thật; "thấy" là nhìn trên ảnh chụp.

| Điều thấy được | Trang nào | Cách biết | Với mình |
|---|---|---|---|
| Ô chọn khu vực nằm ngay trên thanh đầu trang; trang sản phẩm của Thế Giới Di Động ghi "Giá tại Hồ Chí Minh" | Thế Giới Di Động, CellphoneS ("Hồ Chí Minh", "Cửa hàng gần bạn"), Hoàng Hà ("Xem cửa hàng gần bạn") | Thấy: `anh-chup/tgdd-trang-chu.jpg`, `tgdd-trang-san-pham.jpg`, `cellphones-trang-chu.jpg` | Làm: ô "Giao đến" ở đầu trang, dùng để sắp sản phẩm theo cửa hàng gần nhất còn hàng. Không đổi giá theo khu vực vì giá là một giá chung |
| Giá đỏ đậm 16px kèm giá gạch, % giảm, "Đã bán", "1/5 Suất" | Cả bốn. Màu đo được: Thế Giới Di Động `rgb(221,47,44)`, CellphoneS `rgb(196,0,22)`, Fahasa `rgb(201,33,39)` | Đo | Không chép. Giá in màu chữ chính, đậm 19px. Cherry trầm `#A9566A` là màu nhấn duy nhất, chỉ cho thao tác và mục đang chọn; giá không dùng Cherry. |
| Ô tìm kiếm cao 38–40px, gợi ý theo mùa trong chữ mờ ("Mua Galaxy Z Fold8", "Xmas Laptop", "Sách Tết") | Thế Giới Di Động (bo tròn hẳn), Fahasa (bo 8px), Hoàng Hà 38px | Đo | Làm: cao 46px, chữ mờ gợi ý, thêm nút quét mã vạch vì nhân viên cũng dùng ô này để tra |
| Danh mục là lưới biểu tượng ngay dưới phần mở đầu | Hoàng Hà (8 × 2 ô), Fahasa (hàng 10 biểu tượng), Thế Giới Di Động (hàng biểu tượng trong thanh điều hướng) | Thấy: `hoangha-danh-muc.jpg`, `fahasa-trang-chu.jpg` | Làm: 8 ô kèm số mẫu, bấm vào thì lọc luôn lưới sản phẩm bên dưới |
| Tra cứu đơn hoặc cam kết bảo hành được đưa lên đầu trang | Hoàng Hà ("Tra cứu đơn hàng" ở dải tiện ích), Thế Giới Di Động ("Hư gì đổi nấy 12 tháng tại 3.376 siêu thị" trên trang sản phẩm) | Thấy | Đề xuất: "Tra cứu bảo hành" ở đầu trang và một khối thử ngay trên trang chủ. Cần chốt cách xác minh khách (xem câu hỏi bên dưới) |
| Cửa sổ quảng cáo, hộp đồng ý cookie và khung chat che phần mở đầu ngay khi vào | Thế Giới Di Động (vòng quay), Hoàng Hà (quảng cáo Giáng sinh và cookie cùng lúc), CellphoneS (cookie và chat) | Thấy: `tgdd-popup-quang-cao.jpg`, `hoangha-popup-va-cookie.jpg` | Bỏ. Người vào trang thấy ngay câu hứa và sản phẩm |

Điều cả bốn đều làm nên giữ: nền xám nhạt với thẻ trắng (Hoàng Hà `#f4f4f4`, Fahasa `#f0f0f0`), khung nội dung rộng khoảng 1200px, chữ không chân. Ba trong bốn trang dùng phông Inter; mình chọn **Be Vietnam Pro** (vẽ cho tiếng Việt) cho nội dung và **Bricolage Grotesque** cho tiêu đề để không giống họ.

## Những gì bỏ qua

- **Đồng hồ đếm ngược, giờ vàng, vòng quay, mã giảm giá**: nghiệp vụ không có khuyến mãi.
- **Trả góp, thu cũ đổi mới, giá thành viên riêng** (CellphoneS ghi "Smember giảm đến…"): không có trong nghiệp vụ. Hạng thành viên của mình chỉ để tích và đổi điểm.
- **Danh mục lớn kiểu Fahasa** (hàng chục nhóm): chuỗi bán ít nhóm hàng hơn, 8 nhóm đủ.
- **Đổi cả giao diện theo mùa**: tốn công thay đổi, vẫn bỏ qua. Dịp năm mới 2027 chỉ thêm một trang riêng "Recap 2026" (`/tong-ket-nam`); mẫu tĩnh kèm số liệu minh họa ở `giao-dien-mau/recap-2026/index.html`.

## Chưa kiểm chứng được

- **Trang quản trị của các chuỗi trên**: là hệ thống nội bộ, không xem được. Ba trang quản trị mẫu dựa vào `docs/nghiep-vu.md` (mục 3 phân quyền, 9 duyệt, 10 báo cáo) và trang quản trị Filament hiện có.
- **Thư viện mẫu màn hình Mobbin**: công cụ trả lỗi cần gói trả phí, nên không dùng được.

## Quyết định trong bản mẫu

| Mục | Giá trị |
|---|---|
| Nền trang / bề mặt thẻ / khối phụ | `#ffffff` / `#ffffff` có viền `#e5e5ea` / `#f5f5f7` |
| Chữ chính / chữ phụ | `#1d1d1f` / `#6e6e73` |
| Màu nhấn | Cherry trầm `#A9566A` (rê chuột, nhấn: `#873d52`; nền mục đang chọn: `#fbf3f5`) cho nút chính, liên kết, mục đang chọn, ô đánh dấu, dấu chấm thương hiệu, theo cách Apple dùng một màu nhấn trên nền trắng |
| Nút phụ | Nền trắng, viền `#d2d2d7`; nút tối `#1d1d1f` cho thao tác trung tính |
| Lấy nét bàn phím | Viền Cherry 2px (4,97:1 trên trắng) |
| Còn hàng, tốt | `#1e7f4f` trên nền `#e5f2ea` |
| Màu dữ liệu biểu đồ | `#257de0`, sau đó `#f47230`, `#00b894` (bảng màu đã kiểm tra cho người mù màu); khi có từ 2 đường trở lên thì có chú giải và tên ở cuối mỗi đường |
| Trạng thái | Luôn có chữ đi kèm màu: Hết hàng, Dưới mức, Chờ xác nhận, Đang giao… |
| Bo góc | 8 / 14 / 24px; thẻ sản phẩm 20px |
| Phông | Be Vietnam Pro 400–700, Bricolage Grotesque cho tiêu đề |

Số liệu trong trang quản trị sinh từ một hạt giống cố định, nên các tổng luôn khớp: cộng các cửa hàng bằng doanh thu ở thẻ chỉ số, doanh số từng nhân viên cộng lại bằng doanh thu hôm nay của cửa hàng.

## Câu hỏi cần chốt trước khi làm thật

1. **Một trang tổng quan hay ba?** Nghiệp vụ mục 10 ghi "mỗi cấp quản lý xem cùng màn hình, trong phạm vi của mình". Bản mẫu vẽ ba cách nhấn để dễ so sánh. Gợi ý: một trang Tổng quan trong Filament, mỗi khối hiện theo quyền và phạm vi; ba trang mẫu là ba trường hợp của cùng trang đó.
2. **Khách tự tra cứu bảo hành trên web?** Nghiệp vụ hiện chỉ có tra cứu tại quầy. Mở cho khách thì tra bằng số điện thoại sẽ lộ lịch sử mua của người khác, nên cần mã xác minh gửi qua tin nhắn hoặc chỉ cho tra bằng mã hóa đơn kèm số sê-ri.
3. **Doanh số từng nhân viên và chỉ tiêu tháng** đang ở trạng thái chờ chốt (mục 11); trang mẫu đánh dấu "chờ chốt" ở mọi chỗ dùng tới.
4. **Màu chủ đạo của trang quản trị**: chốt 26/12/2026 dùng Cherry làm màu chính của Filament (600 `#A9566A`, 700 `#873D52`); nền trắng, nút xóa vẫn đỏ.
