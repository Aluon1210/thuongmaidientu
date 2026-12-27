# Mô-đun 6: Khách hàng và điểm

Hồ sơ khách theo số điện thoại, xác minh số, lịch sử mua, điểm, hạng thành viên.

Lớp mới đặt trong `App\Modules\KhachHang`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `khach_hang`, `lich_su_diem`, `thu_da_gui`.

## Ca sử dụng

- [UC-601](../../../docs/ca-su-dung.md#uc-601) Sửa thông tin nhận hàng
- [UC-602](../../../docs/ca-su-dung.md#uc-602) Xác minh số điện thoại
- [UC-603](../../../docs/ca-su-dung.md#uc-603) Tự xóa tài khoản
- [UC-604](../../../docs/ca-su-dung.md#uc-604) Tra cứu, sửa hồ sơ khách
- [UC-605](../../../docs/ca-su-dung.md#uc-605) Tích điểm (đã có) và thu hồi điểm (đã có khi hủy đơn, chưa có khi trả hàng)
- [UC-606](../../../docs/ca-su-dung.md#uc-606) Đổi điểm thành tiền tại quầy (máy chủ `DoiDiem`, ô dùng điểm ở hộp thu tiền)
- [UC-607](../../../docs/ca-su-dung.md#uc-607) Xem hạng thành viên và điểm (`KhachHang::hang()` dùng ở quầy, quản trị và trang tài khoản khách)

## Mã

Đã dời hết vào đây ngày 25/12/2026. `ThongTinThanhVien` đọc điểm, hạng và lịch sử điểm cho `/tai-khoan/thanh-vien` và thẻ ở `/tai-khoan`. `LichSuMua` gọi `TraCuuHoaDon` và `DonCuaKhach` của [`DonTrucTuyen`](../DonTrucTuyen/README.md). `TichDiem` nghe sự kiện `DonHoanThanh` và `DonDaHuy` của mô-đun đó; đơn cũ thì chạy `php artisan diem:cong-bu`.
