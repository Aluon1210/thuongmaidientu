## Context

`DanhMucWeb::doc()` dựng mảng mọi sản phẩm đang bán cho cả ba trang khách, rồi lọc và sắp trong PHP. Trang chỉ vẽ 12 sản phẩm.

## Decisions

- Một truy vấn gốc (sản phẩm đang bán, kèm giá thấp nhất) nhận các điều kiện lọc; số đếm của từng bộ lọc là truy vấn gộp nhóm bỏ qua chính bộ lọc đó.
- Thẻ sản phẩm (giá, còn hàng, ảnh, đánh giá) luôn đọc trực tiếp theo mã của trang. Bộ nhớ đệm chỉ giữ mã sản phẩm, số đếm và chỉ mục tìm, nên đệm cũ không làm sai giá hay còn hàng đang hiện.
- Xóa đệm bằng số phiên bản dùng chung theo cơ sở dữ liệu, đổi sau khi giao dịch ghi xong: sự kiện lưu, xóa của `SanPham`, `BienThe`, `NhomHang`, `OrgUnit`, và trong `GhiKho` (nơi duy nhất đổi tồn).
- Khóa dữ liệu đệm kèm đường dẫn thư mục mã và tên cơ sở dữ liệu, vì các thư mục làm việc dùng chung Redis và cùng tiền tố.
- Đệm sống tối đa 10 phút, ngắn hơn nếu có sản phẩm hẹn giờ đăng sớm hơn.
- Menu và cửa hàng không đệm: hai truy vấn nhỏ, đệm chỉ thêm chỗ sai.
- Tự tải thêm tối đa 3 lần rồi dừng ở nút "Xem thêm", để còn xuống được chân trang.

## Risks / Trade-offs

- Ghi thẳng bằng `DB::table` ngoài `GhiKho` không báo cho đệm; số đếm chậm tối đa 10 phút.
- Thêm chỗ ghi đánh giá (ND-06) thì gọi `DanhMucWeb::xoaDem()`.

## Kết quả đo (24/12/2026)

Máy phát triển, `artisan serve`, tắt gỡ lỗi, MariaDB 11.8 tạm riêng (xóa sau khi đo) với 1.039 sản phẩm, trong đó 1.000 do `DuLieuLonSeeder` sinh.

| Trang | Máy chủ trước (đệm trống / đã có, giây) | Sau | LCP trước → sau (ms, 375 điểm ảnh) |
|---|---|---|---|
| `/` | 0,21 / 0,17 | 0,20 / 0,12 | 388 → 360 |
| `/cua-hang` | 0,44 / 0,40 | 0,20 / 0,12 | 500 → 256 |
| `/cua-hang` lọc điện thoại, giá tăng | 0,22 / 0,17 | 0,19 / 0,12 | 368 → 336 |
| Trang sản phẩm | 0,23 / 0,15 | 0,15 / 0,14 | 400 → 604 |

- Số yêu cầu (4) và dung lượng mỗi trang gần như không đổi; CLS khi mở trang là 0.
- LCP đo một lần mỗi trang; "trước" của máy chủ là mã trước thẻ này trên cùng dữ liệu.
- Mạng Slow 4G (chỉ đo mã mới): tải trang 1,45 giây, tải thêm 1,1 giây có khung chờ.
- Tự tải thêm ban đầu gây CLS 0,189 do khung chờ đẩy khối "Xem thêm"; ẩn khối đó trong lúc tự tải, còn 0.
