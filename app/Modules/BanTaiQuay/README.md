# Mô-đun 4: Bán tại quầy và ca làm

Ca làm, giỏ tại quầy, thu tiền, giảm giá, hủy, đổi trả, in hóa đơn, tra cứu hóa đơn, chốt két.

Lớp mới đặt trong `App\Modules\BanTaiQuay`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `ca_lam`; `don_hang` và `chi_tiet_don_hang`, chỉ đơn `tai_quay`.

## Ca sử dụng

- [UC-401](../../../docs/ca-su-dung.md#uc-401) Mở ca làm
- [UC-402](../../../docs/ca-su-dung.md#uc-402) Lập giỏ tại quầy
- [UC-403](../../../docs/ca-su-dung.md#uc-403) Thu tiền và hoàn thành đơn (chưa làm)
- [UC-404](../../../docs/ca-su-dung.md#uc-404) Trả một đơn bằng nhiều cách (chưa làm)
- [UC-405](../../../docs/ca-su-dung.md#uc-405) Trả bằng QR, tự nhận báo tiền (chưa làm)
- [UC-406](../../../docs/ca-su-dung.md#uc-406) Giảm giá trên đơn (chưa làm)
- [UC-407](../../../docs/ca-su-dung.md#uc-407) Báo quản lý xem lại giảm giá, hủy đơn (chưa làm)
- [UC-408](../../../docs/ca-su-dung.md#uc-408) Hủy đơn đã thu tiền trong ca (chưa làm)
- [UC-409](../../../docs/ca-su-dung.md#uc-409) Đổi và trả hàng (chưa làm)
- [UC-410](../../../docs/ca-su-dung.md#uc-410) In hóa đơn và mở két (chưa làm)
- [UC-411](../../../docs/ca-su-dung.md#uc-411) Tra cứu hóa đơn và bảo hành
- [UC-412](../../../docs/ca-su-dung.md#uc-412) Đóng ca, đếm két, xác nhận ca (một phần)
- [UC-413](../../../docs/ca-su-dung.md#uc-413) Nhận tiền thu hộ vào ca (một phần)

## Mã

Đã dời hết vào đây ngày 25/12/2026. Phần tra cứu hóa đơn gọi `TraCuuHoaDon` của [`DonTrucTuyen`](../DonTrucTuyen/README.md).
