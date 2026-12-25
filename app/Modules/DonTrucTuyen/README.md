# Mô-đun 5: Đơn trực tuyến

Trang mua hàng, giỏ, đặt hàng, đơn đã mua, cửa hàng xử lý đơn. Giữ luôn phần lõi của đơn hàng mà quầy dùng chung.

Lớp mới đặt trong `App\Modules\DonTrucTuyen`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `don_hang`, `chi_tiet_don_hang`, `thanh_toan`.

## Ca sử dụng

- [UC-501](../../../docs/ca-su-dung.md#uc-501) Xem, tìm và lọc hàng
- [UC-502](../../../docs/ca-su-dung.md#uc-502) Xem một sản phẩm
- [UC-503](../../../docs/ca-su-dung.md#uc-503) Đăng ký tài khoản
- [UC-504](../../../docs/ca-su-dung.md#uc-504) Quản lý giỏ hàng
- [UC-505](../../../docs/ca-su-dung.md#uc-505) Đặt hàng, trả khi nhận
- [UC-506](../../../docs/ca-su-dung.md#uc-506) Đặt hàng, trả trước bằng QR (chưa làm)
- [UC-507](../../../docs/ca-su-dung.md#uc-507) Xem đơn đã mua và bảo hành
- [UC-508](../../../docs/ca-su-dung.md#uc-508) Khách tự hủy đơn
- [UC-509](../../../docs/ca-su-dung.md#uc-509) Xác nhận đơn và giao hàng
- [UC-510](../../../docs/ca-su-dung.md#uc-510) Ghi đã giao, đã thu tiền
- [UC-511](../../../docs/ca-su-dung.md#uc-511) Ghi giao không thành
- [UC-512](../../../docs/ca-su-dung.md#uc-512) Cửa hàng hủy đơn
- [UC-513](../../../docs/ca-su-dung.md#uc-513) Chuyển đơn sang cửa hàng khác
- [UC-514](../../../docs/ca-su-dung.md#uc-514) Gửi thư báo tình trạng đơn (chưa làm)
- [UC-515](../../../docs/ca-su-dung.md#uc-515) Chọn vị trí giao hàng thật (chưa làm)
- [UC-516](../../../docs/ca-su-dung.md#uc-516) Hoàn tiền đơn đã trả trước (chưa làm)

## Mã đang chạy thuộc mô-đun này

Còn nằm ở chỗ cũ, tính từ `app/`:

- `Actions/DatHang.php`
- `Actions/XuLyDonHang.php`
- `Filament/Resources/DonHang/DonHangResource.php`
- `Filament/Resources/DonHang/Pages/ListDonHang.php`
- `Filament/Resources/DonHang/Pages/ViewDonHang.php`
- `Livewire/TrangMuaHang.php`
- `Models/ChiTietDonHang.php`
- `Models/DonHang.php`
- `Policies/DonHangPolicy.php`
- `Support/DanhMucWeb.php`
- `Support/DonCuaKhach.php`
- `Support/GioHang.php`
- `Support/LocSanPham.php`
- `Support/TraCuuHoaDon.php`
