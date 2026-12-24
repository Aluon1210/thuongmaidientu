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

## Cách đo

Gọi trang ngay trong tiến trình PHP (`tests/Tai/DoTaiTest.php`), nên không tính máy chủ web và mạng. Có một lần chạy mở đầu không tính để nạp lớp và biên dịch giao diện. Người xem trang quản trị là chủ (thấy mọi đơn vị). MariaDB 11.8 cấu hình mặc định, PHP 8.5, bộ nhớ đệm kiểu `database`.

Cơ sở dữ liệu đo là `khoinghiep_do_tai` trong một MariaDB riêng (container `khoinghiep-do-tai`, cổng 3310, ổ đĩa `khoinghiep-do-tai-data`), vì tài khoản `khoinghiep` không được tạo cơ sở dữ liệu trên máy chủ chung. Container đang tắt, dữ liệu còn nguyên.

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

Tạo lại dữ liệu từ đầu trên một cơ sở dữ liệu trống: `migrate`, rồi `db:seed` lần lượt `RoleSeeder`, `DemoOrgSeeder`, `DemoSanPhamSeeder`, `DuLieuLonSeeder`, `DuLieuTaiSeeder`. Hai bộ cuối từ chối chạy trên môi trường thật và trên cơ sở dữ liệu không có `_do_` trong tên.
