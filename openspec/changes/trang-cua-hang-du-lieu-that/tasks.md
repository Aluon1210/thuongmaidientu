# Danh sách việc

## 1. Điều kiện trước

- [x] 1.1 Ghi phê duyệt vào `design.md`

## 2. Lớp đọc dữ liệu

- [x] 2.1 Chuyển danh sách sản phẩm sang `database/seeders/DuLieuSanPhamMau.php`, sửa `DemoSanPhamSeeder` và kiểm thử của nó
- [x] 2.2 Viết `app/Support/DanhMucWeb.php`: nhóm hàng, sản phẩm đang bán, giá, thuộc tính, tồn theo cửa hàng, đánh giá, lượt bán, khoảng cách

## 3. Giao diện

- [x] 3.1 Cho `pages::cua-hang` và chân trang dùng `DanhMucWeb`; thêm trạng thái trống, ẩn dòng sao khi chưa có đánh giá
- [x] 3.2 Xóa `app/Support/CuaHangMau.php`

## 4. Kiểm chứng và tài liệu

- [x] 4.1 Cho `StorefrontTest` chạy trên dữ liệu mẫu; thêm kiểm thử sản phẩm không được đăng, biến thể tắt, hết hàng, cửa hàng thiếu tọa độ, trang trống, số câu truy vấn
- [x] 4.2 Chạy kiểm thử, PHPStan, Pint
- [x] 4.3 Mở `/cua-hang` trên trình duyệt: xem, lọc, xem thêm, màn hình điện thoại
