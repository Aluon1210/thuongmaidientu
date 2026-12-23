# Thay đổi đặc tả

## Purpose

Quy định dữ liệu có sẵn khi cài hệ thống lên máy chủ thật, để chủ doanh nghiệp gán nhân viên được ngay mà không phải gõ lại cây tổ chức.

## ADDED Requirements

### Requirement: Nạp công ty và cửa hàng trên máy chủ thật

Khi chạy dữ liệu mẫu ở môi trường `production` và chưa có đơn vị nào dưới gốc, hệ thống MUST tạo các vai trò mặc định, đặt thông tin công ty cho đơn vị gốc và tạo cây đơn vị đã khai báo trong một giao dịch cơ sở dữ liệu. Hệ thống MUST NOT tạo tài khoản người dùng hay mật khẩu.

#### Scenario: Cài mới trên máy chủ thật

- **Trước đó** cơ sở dữ liệu trống và `APP_ENV=production`
- **WHEN** người triển khai chạy `php artisan migrate --seed --force`
- **THEN** đơn vị gốc mang tên công ty thật, các đơn vị đã khai báo nằm đúng đơn vị cha, và không có tài khoản nào

#### Scenario: Dữ liệu khai báo sai

- **WHEN** dữ liệu khai báo có mã đơn vị trùng hoặc đơn vị đặt dưới loại không được phép
- **THEN** lệnh báo lỗi và không đơn vị nào được lưu

### Requirement: Không ghi đè cây tổ chức đang dùng

Khi đã có ít nhất một đơn vị dưới gốc, hệ thống MUST NOT thêm, sửa hay xóa đơn vị nào.

#### Scenario: Chạy lại khi triển khai phiên bản mới

- **Trước đó** chủ đã đổi tên một cửa hàng và xóa một kho trong `/admin`
- **WHEN** người triển khai chạy lại `php artisan migrate --seed --force`
- **THEN** tên mới được giữ và kho đã xóa không xuất hiện lại

### Requirement: Dữ liệu thật chỉ ở máy chủ thật

Ở môi trường khác `production`, lệnh chạy dữ liệu mẫu MUST NOT nạp công ty và cửa hàng thật.

#### Scenario: Máy phát triển và kiểm thử

- **WHEN** chạy dữ liệu mẫu với `APP_ENV` là `local` hoặc `testing`
- **THEN** không đơn vị thật nào được tạo
