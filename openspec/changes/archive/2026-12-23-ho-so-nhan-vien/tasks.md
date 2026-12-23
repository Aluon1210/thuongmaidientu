# Danh sách việc

Chỉ bắt đầu sau khi mục **Phê duyệt** trong `design.md` đã ghi xác nhận của chủ doanh nghiệp. Mọi lệnh `php` chạy bằng PHP 8.5 của Herd. Tài liệu và chú thích viết theo mục Ngôn ngữ trong `AGENTS.md`.

## 1. Cơ sở dữ liệu và lớp dữ liệu

- [x] 1.1 Viết `database/migrations/2026_12_23_100000_them_ho_so_nhan_vien_vao_users.php`: thêm 4 cột theo "Danh sách cột" của `design.md`, cấp mã `NV` + số thứ tự tài khoản (4 chữ số) cho tài khoản có phân công; `down()` bỏ chỉ mục rồi bỏ cột. Kiểm tra trên MariaDB: `php artisan migrate`, `php artisan db:table users`, `php artisan migrate:rollback --step=1`, rồi `php artisan migrate` lại.
- [x] 1.2 Sửa `app/Models/User.php`: thêm 4 cột vào `#[Fillable]`, kiểu ép `encrypted` cho `so_cccd` và `date` cho `ngay_cap_cccd`, thêm `ma_nhan_vien` vào `logOnly`.
- [x] 1.3 Sửa `DemoOrgSeeder::staff()`: gán mã nhân viên cho nhân viên mẫu chưa có mã.

## 2. Giao diện

- [x] 2.1 Sửa `UserForm`: thêm phần "Hồ sơ" (mã nhân viên bắt buộc, không trùng, điền sẵn khi tạo; số CCCD đúng 12 chữ số; ngày cấp không sau hôm nay; nơi cấp), khóa khi tự sửa mình. Thông báo lỗi tiếng Việt.
- [x] 2.2 Sửa `UsersTable`: thêm cột mã nhân viên, tìm và sắp xếp được.
- [x] 2.3 Sửa trang `resources/views/pages/settings/⚡profile.blade.php`: thêm khối chỉ đọc mã nhân viên và CCCD, chỉ hiện khi có mã nhân viên.

## 3. Kiểm thử

- [x] 3.1 Thêm vào `tests/Feature/DatabaseSchemaTest.php`: trùng `ma_nhan_vien` bị từ chối; nhiều tài khoản chưa có mã vẫn lưu được.
- [x] 3.2 Viết `tests/Feature/StaffProfileTest.php` theo tiêu chí nghiệm thu 4–7: biểu mẫu tạo nhân viên điền sẵn mã, báo thiếu mã, mã trùng, CCCD sai định dạng, ngày cấp ở tương lai; cột `so_cccd` lưu dạng mã hóa và đọc ra đúng số gốc; Kế toán không mở được biểu mẫu sửa; ô hồ sơ bị khóa khi tự sửa mình; nhật ký ghi mã nhân viên, không ghi CCCD; trang hồ sơ cá nhân hiện mã và CCCD, khách không thấy khối này.
- [x] 3.3 Chạy `php artisan test --filter=OrgScopeTest`; kiểm thử nào tạo nhân viên qua biểu mẫu mà lỗi vì thiếu mã thì thêm mã vào dữ liệu nhập.

## 4. Tài liệu

- [x] 4.1 Cập nhật `docs/co-so-du-lieu.md`: cột mới của `users`, mã hóa `so_cccd` và rủi ro `APP_KEY`.
- [x] 4.2 Cập nhật `docs/nghiep-vu.md` mục 3.5: hồ sơ nhân viên, ai xem CCCD, nhân viên tự xem; mục 14: các thông tin hồ sơ chưa làm.
- [x] 4.3 Tạo lại `docs/so-do-co-so-du-lieu.html` từ cơ sở dữ liệu đã cập nhật.

## 5. Kiểm tra tổng

- [x] 5.1 Trên MariaDB: `php artisan migrate:fresh --seed` thành công, mọi nhân viên mẫu có mã; ghi kết quả vào `design.md`.
- [x] 5.2 Chạy `composer ci:check` (Pint, PHPStan, toàn bộ kiểm thử); ghi lệnh và kết quả vào `design.md`.
- [x] 5.3 Mở màn hình Nhân viên và trang hồ sơ cá nhân trong trình duyệt, kiểm tra phần "Hồ sơ" hiện đúng.

## Việc sau khi hoàn tất

- Sau khi rà soát xong: `openspec archive ho-so-nhan-vien`, rồi `openspec validate --all --strict`.
- Chỉ lưu phiên bản (commit) khi chủ doanh nghiệp yêu cầu.
