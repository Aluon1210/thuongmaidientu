# Danh sách việc

## 1. Điều kiện trước

- [x] 1.1 Ghi phê duyệt vào `design.md`

## 2. Tiếng Việt, đăng nhập, đăng ký

- [x] 2.1 Đặt ngôn ngữ `vi`, thêm `lang/vi.json` và `lang/vi/{auth,passwords,validation}.php`
- [x] 2.2 Đổi `layouts::auth` sang giao diện cửa hàng; đăng nhập xong về `/`; sửa kiểm thử `Auth/*`

## 3. Trang chủ và giỏ hàng

- [x] 3.1 Cho `/` dùng `pages::cua-hang`, tách đầu trang dùng chung, xóa `welcome.blade.php`, sửa `ExampleTest`
- [x] 3.2 Viết `app/Support/GioHang.php`, hộp chọn biến thể, số trên giỏ; kiểm thử giới hạn số lượng, biến thể ngừng bán, giỏ còn sau đăng nhập
- [x] 3.3 Trang `/gio-hang`
- [x] 3.4 Viết `app/Actions/DatHang.php`; kiểm thử đặt thành công, chọn cửa hàng, thiếu hàng, giá đổi, bấm đúp, thông tin sai, chưa đăng nhập

## 4. Tài khoản khách

- [x] 4.1 Viết `TinNhan` và `XacMinhSoDienThoai`; kiểm thử đúng mã, sai, hết hạn, giới hạn gửi, số thuộc tài khoản khác, chưa có dịch vụ
- [x] 4.2 Trang `/tai-khoan`; kiểm thử sửa thông tin
- [x] 4.3 Trang lịch sử và chi tiết đơn; kiểm thử đơn người khác trả 404, đơn tại quầy chỉ hiện sau xác minh, không lộ giá vốn

## 5. Kiểm chứng và tài liệu

- [x] 5.1 Chạy `composer ci:check` và `npm run build`
- [x] 5.2 Trên trình duyệt, máy tính và 375 px: đăng ký, xác nhận email, bỏ giỏ, đăng nhập, đặt hàng bằng dữ liệu mẫu, xác minh số (mã lấy từ nhật ký), xem đơn
- [x] 5.3 Cập nhật `docs/nghiep-vu.md`, ghi kết quả rà soát vào `design.md`
