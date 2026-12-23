# Đề xuất

## Why

Trang `/cua-hang` đang hiện sản phẩm, giá, tồn kho và đánh giá viết sẵn trong `app/Support/CuaHangMau.php`. Đưa lên máy chủ thật thì khách thấy hàng không có. Cơ sở dữ liệu đã có đủ bảng danh mục và tồn kho, cùng sản phẩm mẫu trên máy phát triển.

## What Changes

- Trang cửa hàng đọc nhóm hàng, sản phẩm, biến thể, tồn kho và cửa hàng từ cơ sở dữ liệu. Giao diện, bộ lọc và cách sắp xếp giữ nguyên.
- Chỉ hiện sản phẩm đã đăng, đã đến giờ đăng, còn kinh doanh và có ít nhất một biến thể còn kinh doanh.
- Số sao và số đánh giá lấy từ đánh giá đã duyệt; "bán chạy" lấy từ đơn hoàn thành. Chưa có đánh giá thì không hiện dòng sao.
- Khoảng cách tính từ khu vực giao đến tọa độ cửa hàng; tên cửa hàng lấy từ cây tổ chức.
- Chưa có sản phẩm nào thì hiện thông báo trống.
- Chuyển danh sách sản phẩm viết sẵn sang thư mục dữ liệu mẫu, chỉ dùng để nạp trên máy phát triển.

**Tác nhân:** khách xem trang web (không cần đăng nhập).

**Mục tiêu nghiệp vụ:** khách chỉ thấy hàng, giá và tồn kho có thật.

**Phạm vi:** trang `/cua-hang` và chân trang của nó. Chỉ đọc, không đổi cấu trúc dữ liệu.

**Ngoài phạm vi:** màn hình nhập sản phẩm trong `/admin`, ảnh sản phẩm thật (vẫn dùng hình vẽ theo nhóm hàng), trang chi tiết sản phẩm, giỏ hàng, đặt hàng.

**Lưu ý trước khi duyệt:** `/admin` chưa có màn hình nhập sản phẩm, nên sau thay đổi này trang cửa hàng trên máy chủ thật sẽ **trống** cho đến khi có cách nhập hàng.

**Tiêu chí nghiệm thu:**

1. Đổi giá, tồn kho hoặc ngừng bán một sản phẩm trong cơ sở dữ liệu thì tải lại trang thấy đúng.
2. Sản phẩm nháp, chờ duyệt, hẹn giờ chưa đến hoặc đã ngừng bán không hiện và không được đếm.
3. Cơ sở dữ liệu chưa có sản phẩm thì trang mở được và báo chưa có sản phẩm.
4. Số câu truy vấn của một lần tải trang không tăng theo số sản phẩm.
5. Các kiểm thử trang cửa hàng hiện có vẫn đạt khi chạy trên dữ liệu mẫu.

## Năng lực

### Năng lực mới

- `trang-cua-hang`: khách xem, lọc và sắp xếp sản phẩm trên trang web.

### Năng lực sửa đổi

Không có.

## Tác động

`resources/views/pages/⚡cua-hang.blade.php`, `resources/views/layouts/cua-hang.blade.php`, `app/Support/` (thay `CuaHangMau` bằng `DanhMucWeb`), `database/seeders/DemoSanPhamSeeder.php`, `tests/Feature/StorefrontTest.php`, `tests/Feature/DemoSanPhamSeederTest.php`.
