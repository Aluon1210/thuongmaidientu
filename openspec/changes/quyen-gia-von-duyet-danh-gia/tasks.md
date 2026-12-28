# Danh sách việc

## 1. Quyền

- [ ] 1.1 Thêm `Xem:GiaVon` vào `config/filament-shield.php` và `RoleSeeder::KE_TOAN`; bỏ "(gồm lãi gộp)" ở nhãn `View:TongQuan`
- [ ] 1.2 Thêm `ViewAny`, `View`, `Update:DanhGia` cho "Quản lý" trong `RoleSeeder`

## 2. Che giá vốn

- [ ] 2.1 Sổ kho: cột "Giá vốn" chỉ hiện khi có quyền
- [ ] 2.2 Tổng quan: bỏ "Lãi gộp" và giá trị tồn theo giá vốn khi thiếu quyền
- [ ] 2.3 Phiếu nhập: `xemGia()` cho danh sách, trang xem, trang sửa
- [ ] 2.4 `ChoDuyet`: không trả tổng tiền khi thiếu quyền

## 3. Kiểm chứng và tài liệu

- [ ] 3.1 Kiểm thử mới: vai trò mẫu; Sổ kho; tổng quan; phiếu nhập (danh sách, mở thẳng, sửa); chờ duyệt; duyệt đánh giá (gốc, cửa hàng, thủ kho)
- [ ] 3.2 Chạy lại `SoKhoManHinhTest`, `PhieuNhapManHinhTest`, `TongQuanTest`, `ChoDuyetTest`, `DanhGiaManHinhTest`, `QuyenKhoTest`, `OrgScopeTest`; Pint và PHPStan
- [ ] 3.3 Cập nhật `docs/nghiep-vu.md`, `docs/api-contract.md`, `docs/ca-su-dung.md`; xóa mục 1 và 3 khỏi "Chờ chủ quyết" trong `docs/dieu-phoi.md`
- [ ] 3.4 Đi lại trên trình duyệt bằng thủ kho và quản lý, khi có dữ liệu đã chạy `RoleSeeder` (điều phối chạy lúc gộp)
