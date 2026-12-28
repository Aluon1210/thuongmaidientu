# Tasks

## 1. Sửa biểu mẫu đơn vị

- [x] 1.1 Thêm kiểm thử vào `OrgScopeTest`: quản lý cửa hàng lưu được cửa hàng mình, gửi `parent_id` khác không đổi được đơn vị cha; chạy thấy trượt trước khi sửa
- [x] 1.2 Sửa `OrgUnitForm` dùng chung một điều kiện khóa; kiểm chứng bằng `php artisan test --filter=OrgScopeTest`
- [x] 1.3 Chạy kiểm thử các nơi dùng màn sửa đơn vị (`QuanLyTinhTest`, `CuaHangNhanDonTest`, `DonHangAdminTest`), Pint và PHPStan trên tệp đã sửa
