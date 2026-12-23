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
