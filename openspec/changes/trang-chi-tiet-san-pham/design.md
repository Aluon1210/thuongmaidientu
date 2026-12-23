# Thiết kế

## Context

Khảo sát ngày 23/12/2026:

- Thẻ sản phẩm `partials/the-san-pham` chưa có liên kết. `san_pham.duong_dan` đã không trùng và đặc tả `danh-muc-san-pham` ghi nó "dùng cho trang sản phẩm".
- `App\Livewire\TrangMuaHang` đã có khu vực giao và thêm vào giỏ (`themBienThe` tự kiểm biến thể đang bán); `DanhMucWeb` có `sanPhamDangBan()`, `bienTheDangBan()`, khoảng cách và hình vẽ theo nhóm.
- Dữ liệu có sẵn: `mo_ta` (ô chữ thường), bộ ảnh `san_pham_anh`, ảnh biến thể `bien_the.anh_id`, `danh_gia` đã duyệt kèm `tra_loi`.
- Bản mẫu `tham-khao/giao-dien-mau/` không có trang chi tiết; giữ kiểu dáng trang chủ và trang cửa hàng. Kỹ năng đã gọi: `thiet-ke-chuc-nang`.

## Goals / Non-Goals

**Goals:** khách quyết định được mua phiên bản nào và biết có giao được không. **Non-Goals:** mục "Ngoài phạm vi" trong đề xuất.

## Decisions

1. Trang Livewire `pages::san-pham`, đường dẫn `san-pham/{duongDan}`, kế thừa `TrangMuaHang`. Tìm qua `DanhMucWeb::sanPhamDangBan()`, không thấy thì 404.
2. Phiên bản đang chọn ở tham số `bt`; không thuộc sản phẩm thì lấy phiên bản đầu tiên còn giao được, không có thì phiên bản đầu tiên.
3. Một ô chọn cho mỗi phiên bản (nhãn "256GB / Đen", nút chọn một, dùng được bằng bàn phím), không làm lưới chọn hai tầng.
4. Mô tả in dạng chữ đã thoát ký tự, giữ xuống dòng; không cho HTML.
5. Ảnh: ảnh của phiên bản đang chọn, không có thì ảnh đại diện; bộ ảnh hiện thành hàng ảnh nhỏ bấm để đổi ảnh lớn.
6. Đánh giá: 20 cái mới nhất, gồm tên, số sao, nội dung, ngày và câu trả lời của cửa hàng.

## Màn hình

| Vùng | Nội dung | Hành động |
|---|---|---|
| Đầu trang | đường đi: Trang chủ › nhóm › tên | về nhóm ở `/cua-hang` |
| Cột ảnh | ảnh lớn, hàng ảnh nhỏ | đổi ảnh |
| Cột mua | tên, sao, giá, chọn phiên bản, khu vực giao, bảo hành | **Thêm vào giỏ** |
| Còn ở đâu | cửa hàng, khoảng cách, Còn/Hết | chỉ đường |
| Dưới | mô tả, đánh giá | |

Điện thoại: một cột theo đúng thứ tự trên. Máy tính: ảnh bên trái, cột mua bên phải.

## Kiểm chứng

Kiểm thử: mở được trang; 404 khi chưa đăng; đổi phiên bản đổi giá và nơi còn; `bt` của sản phẩm khác bị bỏ; thêm vào giỏ; hết hàng thì khóa nút; đánh giá chưa duyệt và email không lộ; thẻ có liên kết. Xem trên trình duyệt ở 375 px và máy tính.

## Risks / Trade-offs

- [Dữ liệu mẫu chưa có ảnh, mô tả] → trang trông thưa cho đến khi nhập ở `/admin`.

## Rà soát và kiểm chứng (23/12/2026)

- `php artisan test` (184 đạt), Pint, PHPStan, `npm run build` đều đạt.
- Trên `http://khoinghiep.test` bằng Playwright: bấm tên trên thẻ ở trang chủ mở đúng sản phẩm; đổi phiên bản (chuột và phím mũi tên) đổi mã trên địa chỉ trang; phiên bản hết hàng khóa nút, đúng với tồn trong cơ sở dữ liệu; thêm vào giỏ tăng số trên biểu tượng; ở 375 px không tràn ngang.
- Lệch so với bảng màn hình: khu vực giao đổi ở đầu trang như các trang khác, không lặp lại trong cột mua.
- Chưa kiểm trên trình duyệt: sản phẩm có ảnh thật, bộ ảnh, mô tả, đánh giá (mô tả và đánh giá mới kiểm bằng kiểm thử), bộ đọc màn hình.

## Phê duyệt

**Đã duyệt ngày 23/12/2026.** Người yêu cầu trả lời "Duyệt" cho câu hỏi "Bạn duyệt thiết kế trang chi tiết sản phẩm để mình viết mã chứ?".

## Đợt 2: thiết kế lại

**Đã duyệt ngày 23/12/2026.** Người yêu cầu trả lời "Duyệt thiết kế. Làm đủ bố cục mới theo hồ sơ, chưa có bảng thông số".

### Nguồn đã xem ngày 23/12/2026

Xem trang thật bằng trình duyệt ở 1280×900: `thegioididong.com/dtdd/samsung-galaxy-z-fold8-12gb-256gb` và `cellphones.com.vn/iphone-17-256gb.html`. Kỹ năng đã gọi: `thiet-ke-chuc-nang`.

| Điều thấy được | Ở đâu | Với mình |
|---|---|---|
| Tên, sao, lượt bán, liên kết nhảy tới từng phần nằm trên cả hai cột | cả hai | Áp dụng; "Đã bán" lấy từ đơn hoàn thành, bằng 0 thì ẩn |
| Ảnh lớn có nút trước/sau, số thứ tự, hàng ảnh nhỏ | cả hai | Áp dụng |
| Khối cam kết ngay dưới ảnh | cả hai | Áp dụng, chỉ ghi điều nghiệp vụ có: bảo hành, một giá gồm thuế, trả khi nhận hàng, giao từ cửa hàng gần |
| Chọn dung lượng và màu thành hai hàng ô, ô màu ghi giá | cả hai (ghi giá: CellphoneS) | Áp dụng |
| "Mua ngay" nổi bật cạnh "Thêm vào giỏ" | cả hai | Áp dụng |
| Thanh mua dính đáy | cả hai | Áp dụng |
| Danh sách cửa hàng còn hàng trong cột mua, có gọi và bản đồ | CellphoneS | Áp dụng, đây là thế mạnh của mình |
| Thanh phân bố 5 đến 1 sao | Thế Giới Di Động | Áp dụng |
| Phụ kiện, sản phẩm liên quan | CellphoneS | Áp dụng gọn: cùng nhóm, tối đa 5 |
| Bảng thông số kỹ thuật | cả hai | **Bỏ lần này**: chưa có dữ liệu, cần thêm bảng hoặc cột |
| Đếm ngược, giá gạch, khuyến mãi, trả góp, thu cũ, gói bảo hiểm | cả hai | Bỏ: nghiệp vụ không có |

### Màn hình

Máy tính: hàng tiêu đề; cột trái (ảnh, cam kết, mô tả thu gọn có "Xem thêm", đánh giá); cột phải (giá, phiên bản, **Mua ngay**, Thêm vào giỏ, cửa hàng còn hàng); cuối trang là sản phẩm cùng nhóm. Điện thoại một cột: tên, ảnh, giá, phiên bản, nút mua, cửa hàng, cam kết, mô tả, đánh giá, cùng nhóm.

Giữ màu, chữ, thẻ trắng của các trang hiện có (`resources/css/cua-hang.css`); chỉ học bố cục.

### Quyết định

1. Thay quyết định 3 của đợt 1: hai nhóm nút chọn theo `thuoc_tinh_1`, `thuoc_tinh_2`. Đổi một thuộc tính thì giữ thuộc tính kia nếu có phiên bản khớp, không thì lấy phiên bản đầu tiên có giá trị vừa chọn. Địa chỉ trang vẫn dùng `bt`.
2. "Mua ngay" = `themBienThe` rồi chuyển sang `/gio-hang`; thêm không được thì ở lại và báo lỗi. Món có sẵn trong giỏ vẫn giữ.
3. Thanh dính đáy chỉ hiện khi nút mua đã cuộn khỏi màn hình, không che nội dung cuối trang, nút trùng trạng thái khóa với nút chính.
4. Sản phẩm cùng nhóm lấy từ `danhMuc` đã đọc, dùng lại `partials/the-san-pham`; không thêm truy vấn.
5. Sửa kèm cảnh báo "Using null as an array offset" trong `DanhMucWeb::doc()` khi sản phẩm chưa có ảnh đại diện.

### Kiểm chứng

Kiểm thử thêm: đổi từng thuộc tính; "Mua ngay" vào giỏ rồi chuyển hướng; hết hàng khóa cả hai nút; cùng nhóm không chứa chính nó. Đi lại trên trình duyệt ở 375 px và máy tính, chuột và bàn phím.

### Rà soát và kiểm chứng đợt 2 (23/12/2026)

- `php artisan test`, Pint, PHPStan, `npm run build` đều đạt.
- Trên `http://khoinghiep.test/san-pham/iphone-17-256gb` bằng Playwright, ở 1280 px và 375 px: đổi màu rồi đổi dung lượng thì giữ màu; phiên bản hết hàng khóa cả hai nút; thanh dính đáy hiện khi cuộn qua nút mua và ẩn khi cuộn lên; "Mua ngay" mở `/gio-hang`; không tràn ngang; không có lỗi bảng điều khiển.
- Dữ liệu mẫu chưa có ảnh: nút chuyển ảnh được thử bằng đoạn giao diện chèn vào trang với hai ảnh tạm; phần máy chủ dựng ra có kiểm thử.
- Chưa kiểm trên trình duyệt: ảnh thật, mô tả dài (nút "Xem thêm"), đánh giá và thanh sao, chọn bằng bàn phím, bộ đọc màn hình.
