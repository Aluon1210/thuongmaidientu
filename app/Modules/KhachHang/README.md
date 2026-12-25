# Mô-đun 6: Khách hàng và điểm

Hồ sơ khách theo số điện thoại, xác minh số, lịch sử mua, điểm, hạng thành viên.

Lớp mới đặt trong `App\Modules\KhachHang`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `khach_hang`, `lich_su_diem`.

## Ca sử dụng

- [UC-601](../../../docs/ca-su-dung.md#uc-601) Sửa thông tin nhận hàng
- [UC-602](../../../docs/ca-su-dung.md#uc-602) Xác minh số điện thoại (một phần)
- [UC-603](../../../docs/ca-su-dung.md#uc-603) Tự xóa tài khoản
- [UC-604](../../../docs/ca-su-dung.md#uc-604) Tra cứu, sửa hồ sơ khách
- [UC-605](../../../docs/ca-su-dung.md#uc-605) Tích điểm và thu hồi điểm (chưa làm)
- [UC-606](../../../docs/ca-su-dung.md#uc-606) Đổi điểm thành tiền tại quầy (chưa làm)
- [UC-607](../../../docs/ca-su-dung.md#uc-607) Xem hạng thành viên và điểm (chưa làm)

## Mã đang chạy thuộc mô-đun này

Còn nằm ở chỗ cũ, tính từ `app/`:

- `Actions/XacMinhSoDienThoai.php`
- `Filament/Resources/KhachHang/KhachHangResource.php`
- `Filament/Resources/KhachHang/Pages/EditKhachHang.php`
- `Filament/Resources/KhachHang/Pages/ListKhachHang.php`
- `Filament/Resources/KhachHang/Pages/ViewKhachHang.php`
- `Models/KhachHang.php`
- `Policies/KhachHangPolicy.php`
- `Support/LichSuMua.php`
- `Support/TinNhan.php`
