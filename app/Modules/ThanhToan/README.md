# Mô-đun dùng chung: Thanh toán

Ghi và đổi trạng thái khoản thanh toán cho cả đơn tại quầy lẫn đơn trực tuyến: trả khi nhận, trả trước bằng QR, tiền mặt tại quầy, hoàn tiền. Thêm hình thức trả mới chỉ sửa ở đây.

Lớp mới đặt trong `App\Modules\ThanhToan`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `thanh_toan`. Mô-đun khác muốn ghi thanh toán thì gọi lớp của mô-đun này, không ghi thẳng vào bảng.

## Ca sử dụng

- [UC-403](../../../docs/ca-su-dung.md#uc-403) Thu tiền và hoàn thành đơn tại quầy, phần ghi khoản trả (chưa làm)
- [UC-505](../../../docs/ca-su-dung.md#uc-505) Đặt hàng, trả khi nhận, phần tạo khoản chờ thu
- [UC-506](../../../docs/ca-su-dung.md#uc-506) Đặt hàng, trả trước bằng QR (chưa làm)
- [UC-510](../../../docs/ca-su-dung.md#uc-510) Ghi đã giao, đã thu tiền, phần ghi đã thu
- [UC-516](../../../docs/ca-su-dung.md#uc-516) Hoàn tiền đơn đã trả trước (chưa làm)

## Mã đang chạy thuộc mô-đun này

Chưa có lớp riêng. Bảng `thanh_toan` đang được ghi thẳng trong `app/Actions/DatHang.php` và `app/Actions/XuLyDonHang.php`. Tách ra thành một thẻ riêng sau khi `DonTrucTuyen` dời xong; thẻ QUAY-03 và WEB-03 viết thẳng vào đây.
