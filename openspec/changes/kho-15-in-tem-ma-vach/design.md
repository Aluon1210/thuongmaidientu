# Thiết kế

## Khảo sát

- `bien_the` có `ma_hang` (bắt buộc, không trùng) và `ma_vach` (không trùng, được trống); cả 207 biến thể trong cơ sở dữ liệu dùng chung đang trống `ma_vach`.
- `picqer/php-barcode-generator` 3.4.1 đã cài. Chưa vai trò mẫu nào có quyền sản phẩm.
- CodeGraph không kết nối được, đã tìm bằng công cụ tìm văn bản.

## Quyết định

- Trang `InTem` của `SanPhamResource` (`/admin/san-pham/{record}/in-tem`), quyền theo `SanPhamPolicy::view`; không thêm đường dẫn ngoài trang quản trị.
- Bản in nằm trong khung `iframe` (`srcdoc`): xem trước đúng thứ sẽ in, khổ giấy `@page 50mm 30mm` không dính giao diện quản trị.
- Vạch hẹp nhất 0,25 mm (2 chấm ở máy 203 dpi), tối đa 0,375 mm, chừa lề trắng 10 vạch mỗi bên. Mã không đủ chỗ thì báo, không thu nhỏ.
- Chỉ in ký tự ASCII gõ được (máy quét gõ như bàn phím).
- Tối đa 100 tem mỗi biến thể, 500 tem mỗi lần in.
- Khi làm QUAY-02, ô quét phải tìm theo cả `ma_vach` và `ma_hang`.
- Đã đọc kỹ năng `thiet-ke-chuc-nang`; dùng thành phần Filament sẵn có nên không khảo sát giao diện ngoài. Trạng thái: đang tải (`wire:loading`), trống (chưa có biến thể hoặc 0 tem), lỗi (mã không in được, quá 500 tem), không có quyền (403), thành công (xem trước và hộp in).

## Phê duyệt

Chủ dự án duyệt ngày 23/12/2026 trong phiên Claude Code của con 1, câu xác nhận "Duyệt kế hoạch; làm tem cuộn 50×30 mm, mỗi hàng một tem".

## Kết quả rà soát và kiểm thử (23/12/2026)

- `InTemTest` (5 kiểm thử) đạt: số tem mặc định, giới hạn số lượng, mã không in được, quyền xem.
- Trên `khoinghiep-con1.test` bằng tài khoản chủ: tem xem trước đúng 189×113 điểm ảnh (50×30 mm), không tràn; đổi số lượng cập nhật bản xem trước; nút "In tem" gọi hộp in của khung. Xem ở 375, 768, 1440px, không tràn ngang.
- In bản tem ra PDF bằng Chrome không giao diện: 3 tem thành 3 trang 50,1×30,0 mm, không có trang trắng.
- Quản lý cửa hàng A01 mở thẳng đường dẫn bị 403.
- Chưa kiểm: in ra giấy và quét bằng máy quét thật (mục 2.4, chờ chủ dự án). Chưa giải mã vạch bằng công cụ nào khác.

