# Danh sách việc

## 1. Điều kiện trước

- [x] 1.1 Ghi phê duyệt vào `design.md`

## 2. Dữ liệu và quyền

- [x] 2.1 Thêm `app/Models/DonHang.php`, `ChiTietDonHang.php`, khai `don_hang` trong `Relation::morphMap`
- [x] 2.2 Thêm `DonHangPolicy` (đủ mọi hàm), quyền `XuLy:DonHang` trong `config/filament-shield.php`, quyền mặc định trong `RoleSeeder`; sửa `OrgScopeTest` nếu bị tác động

## 3. Nghiệp vụ xử lý đơn

- [x] 3.1 Viết `XuLyDonHang::xacNhan` và `huy`; kiểm thử trừ tồn, sổ kho, giá vốn, hai dòng cùng biến thể, thiếu tồn không ghi gì, người giao ngoài cửa hàng, ngoài phạm vi, không quyền, gọi lại trên đơn đã xử lý
- [x] 3.2 Viết `hoanThanh` và `giaoThatBai`; kiểm thử thu tiền, ca đang mở, hạn bảo hành theo giờ Việt Nam và cuối tháng, sê-ri, nhập về và tính lại giá vốn, nhật ký

## 4. Màn hình

- [x] 4.1 Thêm `app/Filament/Resources/DonHang/` (danh sách, thẻ lọc, chi tiết, bốn hộp thoại, số đơn chờ), nhóm "Bán hàng"; kiểm thử phạm vi danh sách, mở đường dẫn đơn cửa hàng khác, nút theo trạng thái và quyền

## 5. Báo đơn mới

- [x] 5.1 Tạo bảng `notifications`, bật `->databaseNotifications()`, thêm bước báo vào `DatHang`; kiểm thử đúng người nhận, chuyển cho chủ khi cửa hàng không có người, lỗi thông báo không làm hỏng đặt hàng

## 6. Kiểm chứng và tài liệu

- [x] 6.1 Chạy `composer ci:check` (gồm `DatHangTest`, `TaiKhoanKhachTest`, `OrgScopeTest`, `DatabaseSchemaTest`)
- [x] 6.2 Trên trình duyệt với dữ liệu mẫu, máy tính và 375 px: khách đặt đơn ở A02; đăng nhập `ql.a01@example.com`, chọn "Đang làm ở" A02 (thu ngân); thấy chuông và số đơn chờ; xác nhận, quét sê-ri, báo đã giao; đơn thứ hai báo giao không thành; đơn thứ ba hủy; đổi sang A01 thì không thấy đơn A02; khách xem lại trạng thái và hạn bảo hành. Mong đợi: tồn, sổ kho, thanh toán đúng như đặc tả
- [x] 6.3 Cập nhật `docs/nghiep-vu.md` (mục 3.2, 13, 13.8), `docs/co-so-du-lieu.md`; ghi kết quả rà soát vào `design.md`
