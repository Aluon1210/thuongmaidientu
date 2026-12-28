## 1. Cửa hàng nhận đơn

- [x] 1.1 Cột, mô hình, phạm vi `nhanDonWeb`, dữ liệu mẫu
- [x] 1.2 Lọc ở `DanhMucWeb`, `DatHang`, `XuLyDonHang`
- [x] 1.3 Ô bật ở màn Đơn vị và quyền `batNhanDonWeb`

## 2. Bán kính giao

- [x] 2.1 Cài đặt `ban_kinh_giao_km`, tệp trong `database/settings`, ô ở trang Cài đặt
- [x] 2.2 Thay mọi chỗ dùng 100 km

## 3. Kiểm chứng

- [x] 3.1 Kiểm thử lọc, Pint, PHPStan, `openspec validate --strict`
- [x] 3.2 Thử màn Đơn vị và Cài đặt ở 375px, cập nhật hướng dẫn và tài liệu

## Rà soát trước khi lưu trữ

NM-14, 28/12/2026, mã tại `c9da14a` (`main`). Danh sách việc đã tick đủ. Chạy lại trên SQLite kiểm thử của hồ sơ: `CuaHangNhanDonTest`, `CongTacNhanDonTest`; đạt (chung một lượt 7 hồ sơ: 77 kiểm thử, 76 đạt, 1 bỏ qua). Đặc tả chính được cập nhật bằng `openspec archive`.
