## 1. Máy chủ

- [x] 1.1 Tách thao tác giỏ sang `GioQuay` (đọc, ghi có khóa, đặt số lượng); `BanHang` và `ThuTien` dùng chung
- [x] 1.2 `GhepQuet`: tạo, đọc kèm kiểm tra cửa hàng, quyền và ca, ngừng
- [x] 1.3 Kiểm thử: quét hộ thành công; khác cửa hàng; không có quyền; mã ngừng; người đứng quầy đóng ca; mã lạ; giỏ đầy

## 2. Giao diện

- [x] 2.1 Màn "Bán hàng": nút "Quét bằng điện thoại", QR, "Ngừng", tự làm mới khi đang ghép, tên người quét trên dòng
- [x] 2.2 Trang "Quét hộ": camera (có sẵn hoặc `barcode-detector`), ô gõ mã, câu báo, món vừa quét
- [x] 2.3 `npm run build`

## 3. Nghiệm thu và tài liệu

- [x] 3.1 Chạy kiểm thử bán tại quầy, ca, thu tiền, ma trận quyền; Pint, PHPStan
- [ ] 3.2 (chưa làm: dữ liệu dùng chung không có ca mở và hàng có mã vạch còn tồn; luồng đã kiểm bằng `QuetHoTest`) Trên trình duyệt: máy tính bấm "Quét bằng điện thoại"; trang "Quét hộ" ở 375px gõ mã sản phẩm có thật thì giỏ máy tính hiện món trong vài giây; gõ mã lạ thì báo lỗi; bấm "Ngừng" thì điện thoại báo hết hiệu lực
- [ ] 3.3 Thử camera trên điện thoại thật (Android và iPhone) qua HTTPS
- [x] 3.4 Cập nhật `docs/nghiep-vu.md`, `docs/api-contract.md`
