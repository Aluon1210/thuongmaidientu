# Thiết kế

## Context

- `/` và `/cua-hang` cùng chạy `pages::cua-hang`. Đọc dữ liệu qua `DanhMucWeb::doc()`; thêm vào giỏ, hộp chọn biến thể, thẻ sản phẩm và cách tìm cửa hàng gần nhất đều viết trong trang này.
- `org_units` có `address`, `phone` nhưng được để trống; dữ liệu mẫu không có.
- **Nguồn giao diện:** `tham-khao/giao-dien-mau/index.html`, `css/trang-chu.css`, `tham-khao/README.md`. Kỹ năng đã gọi: `thiet-ke-chuc-nang`.

## Goals / Non-Goals

**Goals:** dựng trang chủ theo bản mẫu bằng dữ liệu thật, không lặp mã với trang cửa hàng.

**Non-Goals:** xem mục "Bỏ so với bản mẫu" trong đề xuất; ảnh sản phẩm thật; trang quản lý nội dung.

## Decisions

1. **Trang `pages::trang-chu` riêng.** Phần dùng chung tách ra từ trang cửa hàng: thẻ sản phẩm và hộp chọn biến thể thành `partials`, thao tác giỏ thành một `trait` Livewire, tìm cửa hàng gần nhất chuyển vào `DanhMucWeb`.
2. **Hàng có sẵn:** tối đa 8 sản phẩm giao được đến khu vực, cửa hàng gần nhất trước, bằng nhau thì bán chạy trước.
3. **Thẻ ở phần mở đầu:** sản phẩm đứng đầu danh sách trên, kèm tối đa 3 cửa hàng gần nhất với "Còn" hoặc "Hết".
4. **Cửa hàng:** tên, địa chỉ, điện thoại nếu có; "Chỉ đường" mở bản đồ Google theo tọa độ, chỉ hiện khi có tọa độ.
5. **Tên "ghé"** đặt ở `APP_NAME`; logo, tiêu đề trang, thư và trang quản trị đổi theo.
6. Ô tìm kiếm trên trang chủ gửi sang `/cua-hang?q=`.

## Màn hình

| Phần | Nội dung | Hành động |
|---|---|---|
| Mở đầu | câu hứa, hai nút, thẻ "còn hàng ở đâu" | Xem hàng gần bạn, xem tất cả |
| Danh mục | ô biểu tượng, số mẫu | mở `/cua-hang?nhom=` |
| Có sẵn quanh bạn | 8 thẻ sản phẩm | thêm vào giỏ, xem tất cả |
| Một giá | một sản phẩm, giá trên web và tại ba cửa hàng | không có |
| Đặt hàng | đặt, chờ xác nhận, đang giao, đã giao; trả khi nhận | không có |
| Cửa hàng | danh sách | chỉ đường |

Trên điện thoại mọi phần xếp một cột, ô danh mục bốn cột, sản phẩm hai cột. Kiểu chữ, màu, bo góc dùng lại `cua-hang.css`.

## Dữ liệu và quyền

Chỉ đọc, công khai. Không lấy giá vốn, số tồn hay thông tin người dùng.

## Risks / Trade-offs

- [Cửa hàng chưa có màn hình xử lý đơn mà trang chủ mời đặt hàng] → chưa mở cho khách thật trước khi `man-hinh-don-truc-tuyen` xong.
- [Cửa hàng thiếu địa chỉ, điện thoại] → chỉ hiện tên; nhập ở `/admin`.

## Rà soát và kiểm chứng (23/12/2026)

Khác với thiết kế ở cách làm, không đổi phạm vi: phần dùng chung của hai trang là lớp cha `app/Livewire/TrangMuaHang.php` thay cho `trait`, vì PHPStan không phân tích `trait` chỉ được dùng trong tệp Blade.

- `php artisan test` (156 đạt), Pint, PHPStan và `npm run build` đều đạt.
- Trên `http://khoinghiep.test` bằng Playwright, khách chưa đăng nhập, dữ liệu mẫu: đủ sáu phần; đổi sang Quận 1 thì cửa hàng gần đổi theo; thêm vào giỏ qua hộp chọn biến thể; bấm ô danh mục và tìm kiếm sang `/cua-hang` giữ khu vực. Ở 375 px không tràn ngang.
- Chưa kiểm: bộ đọc màn hình, đi hết trang chỉ bằng bàn phím, ảnh sản phẩm thật (dữ liệu mẫu chỉ có hình vẽ), liên kết "Chỉ đường" trên bản đồ Google.

## Phê duyệt

Người yêu cầu đã chọn ngày 23/12/2026: trang chủ "Theo bản mẫu", tên "ghé". Sau đó, trong cùng cuộc trao đổi, người yêu cầu trả lời "Duyệt" cho câu hỏi "Bạn duyệt thiết kế trang chủ này để mình viết mã chứ?", áp dụng cho đề xuất, đặc tả, thiết kế và danh sách việc.
