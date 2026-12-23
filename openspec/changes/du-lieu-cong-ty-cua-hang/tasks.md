# Danh sách việc

## 1. Điều kiện trước

- [ ] 1.1 Nhận từ chủ: thông tin công ty và danh sách chuỗi, vùng, cửa hàng, kho
- [ ] 1.2 Ghi phê duyệt vào `design.md`

## 2. Nạp dữ liệu

- [ ] 2.1 Viết `database/seeders/CongTySeeder.php` với dữ liệu đã nhận
- [ ] 2.2 Gọi `CongTySeeder` trong `DatabaseSeeder` khi `app()->isProduction()`

## 3. Kiểm chứng và tài liệu

- [ ] 3.1 Viết `tests/Feature/CongTySeederTest.php`: nạp đúng số đơn vị, chạy lại không đổi, không tạo tài khoản, môi trường kiểm thử không nạp
- [ ] 3.2 Chạy `composer ci:check`
- [ ] 3.3 Ghi các bước đưa lên máy chủ thật vào `docs/khoi-chay-du-an.md`
