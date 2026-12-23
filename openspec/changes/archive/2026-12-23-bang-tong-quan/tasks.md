# Danh sách việc

## 1. Nền chung

- [x] 1.1 Tạo `app/Support/BaoCaoBanHang.php` (kỳ, đơn hoàn thành, phạm vi đơn vị) và cho `XepHangCuaHang` dùng; `php artisan test --filter=QuanLyTinhTest` vẫn đạt
- [x] 1.2 Thêm quyền `View:TongQuan` vào `custom_permissions` và `RoleSeeder`; trang Vai trò hiện quyền này và không sinh thêm quyền cho từng ô

## 2. Bảng tổng quan

- [x] 2.1 Trang đầu có bộ lọc kỳ và đơn vị; bỏ `FilamentInfoWidget`
- [x] 2.2 Ô số liệu; kiểm thử doanh thu, lãi gộp, đơn trả, kỳ theo giờ Việt Nam, khớp xếp hạng
- [x] 2.3 Bảng doanh thu theo chuỗi, bán chạy, hết và sắp hết; kiểm thử dữ liệu rỗng và có dữ liệu
- [x] 2.4 Kiểm thử phạm vi (cửa hàng, chuỗi, tỉnh, chủ, mã đơn vị ngoài phạm vi) và người không có quyền

## 3. Kiểm chứng và tài liệu

- [x] 3.1 Chạy `composer ci:check`
- [x] 3.2 Trên `/admin` máy phát triển, mở trang đầu bằng `chu@example.com`, `ql.chuoia@example.com`, `ql.a01@example.com`, `thukho.a01@example.com`, ở màn hình rộng và 375 điểm ảnh; ghi kết quả vào `design.md`
- [x] 3.3 Cập nhật mục 3.2, 10 và 13 của `docs/nghiep-vu.md`
