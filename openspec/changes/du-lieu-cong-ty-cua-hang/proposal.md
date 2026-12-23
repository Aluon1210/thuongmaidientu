# Đề xuất

## Why

Khi đưa lên máy chủ thật, `php artisan migrate --seed` chỉ tạo bảng, đơn vị gốc tên "Doanh nghiệp", cài đặt vận hành và vai trò. Công ty, chuỗi, cửa hàng và kho phải gõ tay trong `/admin`. Chủ doanh nghiệp muốn một lệnh là có sẵn cây tổ chức thật.

## What Changes

- Thêm tệp dữ liệu mẫu `database/seeders/CongTySeeder.php` chứa thông tin thật do chủ cung cấp: công ty, chuỗi, vùng, cửa hàng, kho.
- `DatabaseSeeder` gọi tệp này khi `APP_ENV=production`. Lệnh triển khai là `php artisan migrate --seed --force`.
- Chỉ nạp khi cây tổ chức còn trống (chưa có đơn vị nào dưới gốc), nên chạy lại không ghi đè và không làm sống lại đơn vị đã xóa trong `/admin`.
- Không sửa tệp thay đổi cơ sở dữ liệu nào và không đổi cấu trúc dữ liệu.
- Ghi các bước đưa lên máy chủ thật vào `docs/khoi-chay-du-an.md`.

**Tác nhân:** chủ doanh nghiệp cung cấp thông tin và duyệt; người triển khai chạy lệnh trên máy chủ.

**Mục tiêu nghiệp vụ:** máy chủ mới có đúng công ty và cửa hàng thật để gán nhân viên ngay.

**Phạm vi:** vai trò (dùng `RoleSeeder` sẵn có), công ty, cây tổ chức.

**Ngoài phạm vi:** sản phẩm, khách hàng; tài khoản và mật khẩu (tạo tay bằng `make:filament-user` và `shield:super-admin`); cấu hình máy chủ và tệp `.env` thật; dữ liệu giả ở trang `/cua-hang`.

**Tiêu chí nghiệm thu:**

1. Trên cơ sở dữ liệu trống với `APP_ENV=production`, một lệnh `php artisan migrate --seed --force` cho ra đúng công ty và cây đơn vị đã cung cấp, cùng các vai trò.
2. Chạy lại lệnh đó không thêm, không sửa đơn vị nào.
3. Không có tài khoản nào được tạo.
4. Môi trường khác `production` không nạp dữ liệu thật.

## Năng lực

### Năng lực mới

- `du-lieu-khoi-tao`: dữ liệu có sẵn khi cài hệ thống lên máy chủ thật.

### Năng lực sửa đổi

Không có.

## Tác động

`database/seeders/CongTySeeder.php` (mới), `database/seeders/DatabaseSeeder.php`, `tests/Feature/CongTySeederTest.php` (mới), `docs/khoi-chay-du-an.md`.
