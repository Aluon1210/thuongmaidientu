## Thiết kế

- Dùng lại `CaLamViec::caDeBan`, `HangTaiQuay::gio`, `KhoCuaDon`, `KhachTheoSo`, `GhiThanhToan`. Người bán chọn trong người có phân công ở cửa hàng, mặc định người thu (QĐ-08).
- Khóa tồn trước lần đọc thường đầu tiên; giao dịch thử lại 5 lần để máy sau thấy tồn mới và bị từ chối.
- Chống bấm hai lần ở màn hình: khóa bộ đệm theo giỏ, giỏ xóa sau khi bán nên yêu cầu thứ hai thấy giỏ trống. Gọi thẳng lớp hai lần vẫn ra hai đơn.
- Tiền thối không lưu: `thanh_toan.so_tien` bằng tổng đơn.
- Giao diện: hộp nằm trong khung giỏ, đi cùng hàng đợi quét để mã đang chờ xong trước khi thu; tổng gửi đi là tổng lúc bấm. Căn cứ: màn hình `BanHang` đã duyệt (QUAY-02).

## Người duyệt

Chủ cho giao thẻ kế không cần duyệt từng thẻ (phiên điều phối chuyển, 25/12/2026).
