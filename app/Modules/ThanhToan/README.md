# Mô-đun dùng chung: Thanh toán

Ghi và đổi trạng thái khoản thanh toán cho cả đơn tại quầy lẫn đơn trực tuyến: trả khi nhận, trả trước bằng QR, tiền mặt tại quầy, hoàn tiền. Thêm hình thức trả mới chỉ sửa ở đây.

Lớp mới đặt trong `App\Modules\ThanhToan`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `thanh_toan`, `tien_ve` (tiền chuyển khoản đã về). Mô-đun khác muốn ghi thanh toán thì gọi lớp của mô-đun này, không ghi thẳng vào bảng.

## Ca sử dụng

- [UC-403](../../../docs/ca-su-dung.md#uc-403) Thu tiền và hoàn thành đơn tại quầy, phần ghi khoản trả
- [UC-505](../../../docs/ca-su-dung.md#uc-505) Đặt hàng, trả khi nhận, phần tạo khoản chờ thu
- [UC-506](../../../docs/ca-su-dung.md#uc-506) Đặt hàng, trả trước bằng QR 
- [UC-510](../../../docs/ca-su-dung.md#uc-510) Ghi đã giao, đã thu tiền, phần ghi đã thu
- [UC-516](../../../docs/ca-su-dung.md#uc-516) Hoàn tiền đơn đã trả trước

## Mã

`Actions/GhiThanhToan`, `Actions/DoiChieuTienVe` (đối chiếu tiền về), `Support/MaQrChuyenKhoan` (mã QR chuyển khoản theo chuẩn VietQR), trang `Filament/Pages/TienVeChuaKhop`, `DoiChieuChuyenKhoan` (đối chiếu sao kê khoản gõ tay) và `HoanTien`, sự kiện `Events/TienDaVe`, `Http/Controllers/BaoTienVeController`.
