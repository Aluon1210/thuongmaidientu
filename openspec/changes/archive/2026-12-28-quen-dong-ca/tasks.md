## 1. Máy chủ

- [x] 1.1 Thêm `CaLam::quaNgay()`, câu báo dùng chung và `CaLamViec::caHomNay()`
- [x] 1.2 `BanTaiQuay::hoanThanh`, `DuyetGiamGia::gui`, `ThuTien::daNhanTien`, `TraHang::xem`, `TraHang::tra` dùng `caHomNay()`; `HuyDonTaiQuay::huy` từ chối đơn của ca quên đóng
- [x] 1.3 Kiểm thử: ca hôm nay bán được; ca hôm qua bị từ chối khi gọi thẳng lớp nghiệp vụ và qua màn hình; qua 0 giờ; đóng rồi mở ca mới thì bán được; trả hàng và hủy đơn trên ca cũ bị từ chối; nhận thu hộ trên ca cũ vẫn được

## 2. Giao diện

- [x] 2.1 Màn "Bán hàng": câu nhắc, nút "Đóng ca cũ", ẩn hộp thu tiền; màn "Ca làm": câu nhắc; "Đơn trong ca": câu nhắc, ẩn nút hủy
- [x] 2.2 "Ca chờ xác nhận": thêm ca quên đóng, cột "Mở lúc", ẩn nút xác nhận; kiểm thử phạm vi đơn vị

## 3. Nghiệm thu và tài liệu

- [x] 3.1 Chạy kiểm thử liên quan (ca, đếm két, bán tại quầy, thu hộ, trả hàng, ma trận quyền), Pint, PHPStan
- [x] 3.2 Trên trình duyệt với cơ sở dữ liệu tạm, ở 768px và 1024px: thu ngân có ca hôm qua vào "Bán hàng" (thấy câu nhắc, không thu được), bấm "Đóng ca cũ", đếm và đóng, mở ca mới, bán được; quản lý cửa hàng thấy ca quên đóng ở "Ca chờ xác nhận" (NM-14, 28/12/2026: đạt ở cả 768px và 1024px, không phải sửa mã)
- [x] 3.3 Cập nhật `docs/api-contract.md`, `docs/huong-dan/quan-ly-cua-hang.md`, `docs/ca-su-dung.md`; xóa mục "Quên đóng ca" khỏi "Chờ chủ quyết" trong `docs/dieu-phoi.md`

## Rà soát trước khi lưu trữ

NM-14, 28/12/2026, mã tại `c9da14a` (`main`). Danh sách việc đã tick đủ. Chạy lại trên SQLite kiểm thử của hồ sơ: `QuenDongCaTest`; đạt (chung một lượt 7 hồ sơ: 77 kiểm thử, 76 đạt, 1 bỏ qua). Đặc tả chính được cập nhật bằng `openspec archive`.
