# Đo tốc độ với dữ liệu lớn (thẻ VH-06)

Đo ngày 24/12/2026. Mọi trang trong thẻ mở dưới 2 giây sau khi sửa hai câu truy vấn.

## Dữ liệu

1.000 sản phẩm (3.039 biến thể), 50 cửa hàng, 100.000 đơn (199.725 dòng, rải đều 12 tháng), 20.000 khách, 32.147 dòng tồn, 3.000 ảnh (chỉ có bản ghi, không có tệp).

## Kết quả (giây, lấy lần giữa trong 3 lần)

"Lạnh" là xóa bộ nhớ đệm trước mỗi lần; "nóng" là giữ bộ nhớ đệm.

| Chỗ đo | Lạnh trước khi sửa | Lạnh sau khi sửa | Chậm nhất | Nóng | Số truy vấn lạnh |
|---|---|---|---|---|---|
| Trang chủ `/` | 2,15 | 0,48 | 0,78 | 0,09 | 26 |
| `/cua-hang` | 1,91 | 0,48 | 0,60 | 0,06 | 37 |
| `/cua-hang?sap=ban-chay` | 1,25 | 0,39 | 0,44 | 0,06 | 37 |
| Trang một sản phẩm | 1,17 | 0,37 | 0,39 | 0,12 | 33 |
| Danh sách ảnh để chọn (3.000 ảnh) | 1,54 | 0,78 | 1,02 | 0,88 | 2 |
| Trang sửa sản phẩm | 1,40 | 0,96 | 1,41 | 1,01 | 7 |
| Bảng tổng quan: khung trang | 0,09 | 0,10 | 0,10 | 0,07 | 15 |
| Bảng tổng quan: ô số liệu | 0,93 | 0,52 | 0,63 | 0,75 | 12 |
| Bảng tổng quan: doanh thu theo chuỗi | 0,59 | 0,30 | 0,31 | 0,35 | 3 |
| Bảng tổng quan: bán chạy | 0,36 | 0,23 | 0,29 | 0,25 | 5 |
| Bảng tổng quan: hết hàng | 0,06 | 0,04 | 0,04 | 0,04 | 8 |
| Xếp hạng cửa hàng | 0,50 | 0,42 | 0,47 | 0,58 | 3 |
| Tra cứu hóa đơn theo số điện thoại | 0,26 | 0,12 | 0,13 | 0,18 | 5 |
| Tra cứu hóa đơn theo mã đơn | 0,21 | 0,03 | 0,05 | 0,02 | 4 |
| Tra cứu hóa đơn theo sê-ri | 0,01 | 0,01 | 0,02 | 0,01 | 4 |

Cột "trước khi sửa" lấy từ lượt đo đầu (một lần lạnh mỗi chỗ); những chỗ không sửa lệch nhau giữa hai lượt là do máy đang có việc khác.

## Khách hàng (thẻ KH-01)

Đo cùng ngày, cùng dữ liệu (20.000 khách): danh sách và tìm số của quản lý chuỗi A (19.004 khách trong phạm vi) 0,2 giây, quản lý cửa hàng A01 (1.911 khách) 0,02 giây; lịch sử mua một khách 0,01 giây. Không cần thêm chỉ mục.

## Đã sửa

- **Số "Đã bán"** (`DanhMucWeb::daBan`): nối thẳng 200.000 dòng đơn mất khoảng 0,76 giây mỗi khi đệm hết hạn; gom theo biến thể và trừ đơn chưa hoàn thành còn khoảng 0,21 giây, cùng kết quả (`DaBanTest`).
- **Tra cứu hóa đơn:** điều kiện ghép `OR` làm MariaDB đọc hết đơn hoàn thành qua chỉ mục đơn vị. Nay tra riêng từng cách rồi gộp mã đơn; `EXPLAIN` cho thấy dùng đúng chỉ mục số điện thoại, sê-ri và khóa chính.

Không thêm chỉ mục, không đổi bảng. Mục 3 của thẻ (lọc trong cơ sở dữ liệu) đã làm ở WEB-11.

## Còn phải để ý

- **Ô chọn ảnh** nạp cả kho ảnh, thời gian và dung lượng tăng theo số ảnh: khoảng 0,3 giây mỗi 1.000 ảnh, nên quanh 6.000 ảnh sẽ chạm 2 giây. Lúc đó chuyển sang tìm phía máy chủ (`Anh::luaChon`).
- Sau khi nạp một lượng lớn dữ liệu nên chạy `ANALYZE TABLE`: lượt đo ngay sau khi nạp cho trang chủ tới 7 giây.
- Bảng tổng quan chỉ đo kỳ mặc định (tháng này).

## Đo lại sau khi chia theo nước (31/12/2026, OpenSpec `da-quoc-gia` mục 7.2)

**Dữ liệu:** dựng lại từ đầu theo cách ở cuối trang, cùng quy mô như trên, nay có thêm hai nước:
- Nước Lào: 6 cửa hàng (5 nhận đơn web), 12.031 trên 100.000 đơn, 2.577 giá kíp trong `gia_ban_theo_nuoc`. Cứ 10 sản phẩm thì 1 sản phẩm chưa bán ở Lào.
- Việt Nam: 44 cửa hàng, 87.969 đơn, 3.039 giá đồng.

Giá kíp chỉ để đo, không theo tỷ giá. Đã chạy `ANALYZE TABLE` sau khi nạp.

**Đo khi khách chọn Lào:** danh sách tỉnh, huyện Lào thật còn chờ chủ, nên `DoTaiTest` chỉ trỏ cấu hình `quoc-gia.LA.noi_giao.tep` sang một tệp tạm có một huyện giả trong lúc đo. Tệp `resources/du-lieu/tinh-huyen-lao.php` vẫn rỗng. Mỗi trang đo ở Lào phải có chữ "Nước mua hàng: Lào", để chắc không bị lùi về Việt Nam. Bảng tổng quan đo thêm một lượt khi chủ chọn nước Lào.

**Kết quả** (giây, lạnh, lần giữa trong 3 lần). "Lượt đầu" là lúc chưa sửa gì; "sau khi sửa" là lượt thứ tư (lượt thứ năm lệch không quá 0,04 giây). Số trong ngoặc là số truy vấn.

| Chỗ đo | 24/12 | 31/12 lượt đầu | 31/12 sau khi sửa | So với 24/12 |
|---|---|---|---|---|
| Trang chủ `/` | 0,48 (26) | 0,32 | 0,33 (33) | −31% |
| `/cua-hang` | 0,48 (37) | 0,37 | 0,38 (43) | −21% |
| `/cua-hang?sap=ban-chay` | 0,39 (37) | 0,37 | 0,37 (43) | −5% |
| Trang một sản phẩm | 0,37 (33) | 0,25 | 0,25 (41) | −32% |
| Trang chủ, khách chọn Lào | — | 0,28 | 0,29 (34) | |
| `/cua-hang`, Lào | — | 0,33 | 0,31 (44) | |
| `/cua-hang?sap=ban-chay`, Lào | — | 0,31 | 0,30 (44) | |
| Trang một sản phẩm, Lào | — | 0,25 | 0,24 (42) | |
| Danh sách ảnh để chọn | 0,78 (2) | 0,61 | 0,61 (2) | −22% |
| Trang sửa sản phẩm | 0,96 (7) | 0,73 | 0,72 (22) | −25% |
| Bảng tổng quan: khung trang | 0,10 (15) | **0,17 (83)** | 0,07 (18) | −30% |
| Bảng tổng quan: ô số liệu | 0,52 (12) | **0,85 (48)** | 0,23 (33) | −56% |
| Bảng tổng quan: doanh thu theo chuỗi | 0,30 (3) | 0,26 | 0,06 (8) | −80% |
| Bảng tổng quan: bán chạy | 0,23 (5) | 0,20 | 0,07 (10) | −70% |
| Bảng tổng quan: hết hàng | 0,04 (8) | 0,05 | **0,06 (12)** | +0,02 giây |
| **Bảng tổng quan cả trang** (khung và 4 ô) | 1,19 | 1,53 | 0,49 | −59% |
| Bảng tổng quan, chủ chọn Lào (khung, ô số liệu, theo chuỗi, bán chạy, hết hàng) | — | 0,18 · 0,21 · 0,08 · 0,08 · 0,06 | 0,07 · 0,09 · 0,03 · 0,04 · 0,04 | |
| Xếp hạng cửa hàng | 0,42 (3) | 0,36 | 0,27 (8) | −36% |
| Xếp hạng cửa hàng, Lào | — | 0,09 | 0,07 (7) | |
| Tra cứu hóa đơn theo số điện thoại · mã đơn · sê-ri | 0,12 · 0,03 · 0,01 | 0,01 · 0,01 · 0,01 | 0,01 · 0,01 · 0,01 | |
| Khách hàng chuỗi A: trang đầu · tìm số | 0,2 | 0,16 · 0,16 | 0,14 · 0,15 | |

Trang bán hàng không chậm đi khi chia theo nước, kể cả khi khách chọn Lào. Bảng tổng quan cả trang nhanh hơn ngày 24/12. Riêng ô "hết hàng" chậm hơn 0,02 giây, lý do ở dưới.

**Đã sửa:**
- **Khung bảng tổng quan:** ô chọn "Đơn vị" gọi `PhamViTien::nuoc()` cho từng đơn vị trong cây, tức 66 lần mỗi lần vẽ. Nay tính một lần (`TongQuan::filtersForm`).
- **Lọc theo nước** (`PhamViTien::loc`): truy vấn con "đơn vị của nước" làm MariaDB đi từ bảng đơn vị rồi đọc hết đơn hoàn thành của từng cửa hàng, khoảng 110–140 ms mỗi câu tổng doanh thu. Nay truyền sẵn danh sách id đơn vị, MariaDB dùng chỉ mục (`don_vi_id`, `hoan_thanh_luc`), còn khoảng 11 ms. Cùng kết quả, kiểm thử báo cáo vẫn đạt. Dạng truy vấn con cũ của ngày 24/12 (chưa lọc nước), chạy trên dữ liệu này, cũng mất 121 ms.
- **Nhớ trong một yêu cầu:** `nuocThayDuoc()` và danh sách đơn vị của nước. Trước đây mỗi ô của bảng tổng quan hỏi lại từ 3 đến 7 lần.

**Ô "hết hàng" chậm hơn 0,02 giây:** với danh sách 44 cửa hàng Việt Nam (chiếm 88% số dòng tồn), MariaDB đọc `ton_kho` theo chỉ mục (`don_vi_id`, `bien_the_id`) thay vì đọc cả bảng: 25 ms thay vì 8 ms. Muốn sửa thì phải ép cách đọc riêng cho câu này. Đổi lại, cũng danh sách đó làm các câu đơn hàng nhanh gấp 10 lần, nên giữ. Ở Lào (6 cửa hàng), câu này chỉ mất 5 ms.

## Cách đo

Gọi trang ngay trong tiến trình PHP (`tests/Tai/DoTaiTest.php`), nên không tính máy chủ web và mạng. Có một lần chạy mở đầu không tính để nạp lớp và biên dịch giao diện. Người xem trang quản trị là chủ (thấy mọi đơn vị). MariaDB 11.8 cấu hình mặc định, PHP 8.5, bộ nhớ đệm kiểu `database`.

Cơ sở dữ liệu đo là `khoinghiep_do_tai` trong một MariaDB riêng (container `khoinghiep-do-tai`, cổng 3310, ổ đĩa `khoinghiep-do-tai-data`), vì tài khoản `khoinghiep` không được tạo cơ sở dữ liệu trên máy chủ chung. Dữ liệu hiện tại là bộ hai nước dựng ngày 31/12/2026.

Đo lại:

```powershell
docker start khoinghiep-do-tai
```

Đặt biến môi trường cho phiên lệnh (không sửa `.env`):

```powershell
$env:DB_CONNECTION='mariadb'; $env:DB_PORT='3310'; $env:DB_DATABASE='khoinghiep_do_tai'; $env:CACHE_STORE='database'; $env:SESSION_DRIVER='array'; $env:QUEUE_CONNECTION='sync'; $env:CACHE_PREFIX='dotai_'
```

```powershell
php vendor/bin/phpunit tests/Tai/DoTaiTest.php
```

Đóng phiên lệnh đó khi xong để các biến không dính sang việc khác.

Tạo lại dữ liệu từ đầu trên một cơ sở dữ liệu trống: `migrate`, rồi `db:seed` lần lượt `RoleSeeder`, `DemoOrgSeeder`, `DemoSanPhamSeeder`, `DuLieuLonSeeder`, `DuLieuTaiSeeder` (khoảng 1 phút), rồi `ANALYZE TABLE` mọi bảng. Hai bộ cuối từ chối chạy trên môi trường thật và trên cơ sở dữ liệu không có `_do_` trong tên. Từ 31/12/2026 hai bộ này sinh dữ liệu cả Việt Nam và Lào: cứ 10 cửa hàng thử tải thì 1 cửa hàng ở Lào; đơn, tồn và giá theo nước của cửa hàng.
