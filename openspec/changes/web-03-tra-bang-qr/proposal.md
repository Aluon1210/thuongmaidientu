# Đề xuất

## Why

Khách đặt trên trang web chỉ trả được khi nhận hàng. Thẻ WEB-03 cho quét QR trả trước; cửa hàng chỉ nhận đơn sau khi tiền về.

## What Changes

- Giỏ hàng cho chọn "Trả khi nhận" hoặc "Chuyển khoản QR" (chỉ khi chủ đã đặt tài khoản nhận tiền).
- Đơn QR ở trạng thái `cho_tra_tien`, cửa hàng không thấy. Tiền về đủ trong 15 phút thì sang `cho_xac_nhan`, quá hạn thì `het_han`. Không giữ hàng.
- Đơn đã trả trước mà hủy hoặc giao không thành thì có một khoản cần hoàn; người có quyền duyệt hoàn tay rồi đánh dấu (QĐ-21).
- Tiền về muộn hoặc cửa hàng hết hàng thì báo văn phòng.
- Trang "Tiền về chưa khớp" thêm nút nhập tay khoản tiền đã về (khi chưa nối ngân hàng).
- Không làm: hoàn tiền tự động, thẻ quốc tế, nối ngân hàng thật (chờ QĐ-13).

## Capabilities

### New Capabilities

- `tra-truoc-bang-qr`: đặt hàng trả trước bằng QR, hết hạn và hoàn tiền.

### Modified Capabilities

(không có)

## Impact

`DatHang`, `XuLyDonHang`, `ChotDonChoTraTien` (mới), `DoiChieuTienVe`, `GhiThanhToan`, sự kiện `TienDaVe`, trang `HoanTien` (mới), `TienVeChuaKhop`, `pages/gio-hang`, `pages/chi-tiet-don`, màn hình đơn quản trị, lịch chạy. Không đổi cấu trúc dữ liệu.
