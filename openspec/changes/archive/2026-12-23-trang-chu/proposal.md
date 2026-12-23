# Đề xuất

## Why

Địa chỉ `/` hiện chỉ là danh sách sản phẩm kèm bộ lọc: khách mới vào không biết cửa hàng bán gì, giao thế nào, ở đâu. Trang còn mang tên "Laravel".

## What Changes

- `/` thành trang chủ riêng theo `tham-khao/giao-dien-mau/index.html`: phần mở đầu, ô danh mục, hàng có sẵn gần bạn, một giá, các bước đặt hàng, danh sách cửa hàng. Số liệu lấy từ cơ sở dữ liệu.
- Danh sách đầy đủ và bộ lọc vẫn ở `/cua-hang`.
- Tên trang web đổi thành "ghé".

**Tác nhân:** khách xem trang, không cần đăng nhập.

**Mục tiêu nghiệp vụ:** khách thấy ngay cửa hàng có gì sẵn gần mình và đi tiếp được tới danh sách hoặc giỏ hàng.

**Bỏ so với bản mẫu:** trả bằng QR, tra cứu bảo hành trực tuyến, khối tích điểm và hạng thành viên (chưa chạy thật); số máy còn ở từng cửa hàng (không đưa số tồn ra ngoài); sơ đồ Bắc – Nam, thẻ lọc theo miền, nút quét mã vạch, công tắc và thẻ lọc trên trang chủ (đã có ở `/cua-hang`).

**Lưu ý trước khi duyệt:** câu mở đầu trong bản mẫu là "Máy chính hãng, có sẵn ở cửa hàng gần bạn". Danh mục hiện có cả "Tạp hóa", nên đề xuất dùng "Có sẵn ở cửa hàng gần bạn." Đổi tên trang web làm mọi người đang đăng nhập phải đăng nhập lại một lần.

**Tiêu chí nghiệm thu:**

1. Mở `/` thấy đủ sáu phần; đổi "Giao đến" thì hàng gần bạn đổi theo, giá giữ nguyên.
2. Thêm vào giỏ từ trang chủ giống như ở `/cua-hang`, kể cả chọn biến thể.
3. Chưa có sản phẩm hoặc khu vực không có hàng thì trang vẫn mở được và nói rõ.
4. Không hiện số lượng tồn; không hứa tính năng chưa có.
5. Dùng được ở màn hình 375 px và bằng bàn phím.

## Năng lực

### Năng lực mới

- `trang-chu`: nội dung trang chủ của trang web.

### Năng lực sửa đổi

Không có đặc tả chính nào đổi. Yêu cầu "Trang chủ là trang sản phẩm" trong thay đổi chưa lưu trữ `mua-hang-va-tai-khoan-khach` được thay bằng thay đổi này.

## Tác động

`routes/web.php`, `resources/views/pages/`, `resources/views/partials/`, `app/Support/DanhMucWeb.php`, `app/Livewire/`, `resources/css/cua-hang.css`, `.env`, `.env.example`, kiểm thử trang cửa hàng. Không đổi cấu trúc dữ liệu.
