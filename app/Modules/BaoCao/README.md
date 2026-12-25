# Mô-đun 8: Báo cáo, chỉ tiêu, hoa hồng

Bảng tổng quan, xếp hạng, doanh số theo người bán, chỉ tiêu, hoa hồng. Chỉ đọc đơn hàng và tồn kho.

Lớp mới đặt trong `App\Modules\BaoCao`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `chi_tieu_thang`, `quy_tac_hoa_hong`.

## Ca sử dụng

- [UC-801](../../../docs/ca-su-dung.md#uc-801) Xem bảng tổng quan
- [UC-802](../../../docs/ca-su-dung.md#uc-802) Xem xếp hạng cửa hàng
- [UC-803](../../../docs/ca-su-dung.md#uc-803) Xem doanh số theo người bán
- [UC-804](../../../docs/ca-su-dung.md#uc-804) Đặt và theo dõi chỉ tiêu tháng
- [UC-805](../../../docs/ca-su-dung.md#uc-805) Đổi người bán của đơn đã xong (chưa làm)
- [UC-806](../../../docs/ca-su-dung.md#uc-806) Đặt quy tắc hoa hồng
- [UC-807](../../../docs/ca-su-dung.md#uc-807) Tính và xuất bảng hoa hồng (chưa làm)
- [UC-808](../../../docs/ca-su-dung.md#uc-808) Xem hoa hồng tạm tính (chưa làm)

## Mã

Đã dời hết vào đây ngày 25/12/2026, không đổi hành vi. `BangTongQuan` quyết định ai thấy khối nào, `BaoCaoBanHang` là nơi duy nhất tính doanh thu, khối hiển thị ở `Filament/Widgets`.

BC-07: `QuyTacHoaHong` (model, giữ luôn nghiệp vụ `dat()`/`mucCho()`/`hienHanhVaSapToi()`) và màn hình `Filament/Pages/DatQuyTacHoaHong`. `mucCho()` BC-08 sẽ gọi cho từng dòng đơn, nên nạp toàn bộ quy tắc vào kho nhớ tiến trình (`Cache::store('array')`) ở lần gọi đầu, không dò cơ sở dữ liệu cho từng sản phẩm.
