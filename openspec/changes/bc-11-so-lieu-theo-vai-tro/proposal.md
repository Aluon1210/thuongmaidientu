# Đề xuất: BC-11 Số liệu bảng tổng quan theo vai trò (máy chủ)

## Why

Trang đầu chỉ có một bảng tổng quan; Thu ngân và Thủ kho mở ra thì trống, còn chủ và quản lý xem y hệt nhau.

## What Changes

- Một nơi quyết định người dùng được xem khối số liệu nào, theo quyền của phân công đang dùng (mục 1 của thẻ).
- Mỗi thành phần và mỗi ô số chỉ tính, chỉ trả số của khối được xem.
- Thu ngân thấy đơn trực tuyến chờ xác nhận, đang giao; Thủ kho thấy hàng hết và sắp hết.
- Kiểm thử không xem được số của vai trò khác (mục 2).

Không làm: bố cục từng vai trò (mục 3, 4, CON 1), biểu đồ theo ngày (BC-04), ô chờ duyệt (BC-05). Không thêm quyền mới.

## Capabilities

### New Capabilities

Không có.

### Modified Capabilities

- `bang-tong-quan`: số liệu chia theo vai trò.

## Impact

`app/Support/BangTongQuan.php` (mới), bốn thành phần ở `app/Filament/Widgets`, `TongQuanTest`, mục 10 của `nghiep-vu.md`. Không đổi cấu trúc dữ liệu.

Chủ và quản lý **bớt** ô so với hiện nay: cả hai không còn "Đơn bán", "Giá trị tồn kho", "Bán chạy"; chủ không còn danh sách hàng hết; quản lý không còn bảng doanh thu theo chuỗi.
