# Danh sách việc

## 1. Điều kiện trước

- [ ] 1.1 Nhận từ chủ: thông tin công ty và danh sách chuỗi, vùng, cửa hàng, kho
- [ ] 1.2 Ghi phê duyệt vào `design.md`

## 2. Nạp dữ liệu

- [x] 2.1 Viết `NapCayDonVi`, `CongTySeeder` và tệp mẫu dữ liệu giả `cong-ty-mau.csv`
- [x] 2.2 Gọi `CongTySeeder` trong `DatabaseSeeder` khi `app()->isProduction()`
- [ ] 2.3 Lập `storage/app/cong-ty.csv` trên máy chủ từ dữ liệu chủ gửi (sau 1.1)

## 3. Kiểm chứng và tài liệu

- [x] 3.1 Viết `tests/Feature/CongTySeederTest.php`: nạp đúng số đơn vị, chạy lại không đổi, không tạo tài khoản, môi trường kiểm thử không nạp, máy phát triển bị từ chối, tệp sai báo dòng và không ghi gì
- [ ] 3.2 Chạy `composer ci:check`
- [x] 3.3 Ghi các bước đưa lên máy chủ thật vào `docs/khoi-chay-du-an.md`
