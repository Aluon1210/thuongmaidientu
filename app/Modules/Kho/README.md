# Mô-đun 3: Kho

Tồn, sổ kho, giá vốn, phiếu nhập, chuyển kho, kiểm kê, nhà cung cấp, công nợ, danh sách chờ duyệt.

Lớp mới đặt trong `App\Modules\Kho`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `ton_kho`, `bien_dong_kho`, `phieu_nhap_hang`, `chi_tiet_phieu_nhap_hang`, `phieu_chuyen_kho`, `chi_tiet_phieu_chuyen_kho`, `phieu_kiem_ke`, `chi_tiet_phieu_kiem_ke`, `nha_cung_cap`, `phieu_chi_nha_cung_cap`.

## Ca sử dụng

- [UC-301](../../../docs/ca-su-dung.md#uc-301) Chọn hàng cho cửa hàng
- [UC-302](../../../docs/ca-su-dung.md#uc-302) Đặt mức tồn tối thiểu
- [UC-303](../../../docs/ca-su-dung.md#uc-303) Nhập tồn đầu kỳ
- [UC-304](../../../docs/ca-su-dung.md#uc-304) Quản lý nhà cung cấp
- [UC-305](../../../docs/ca-su-dung.md#uc-305) Lập phiếu nhập hàng
- [UC-306](../../../docs/ca-su-dung.md#uc-306) Duyệt phiếu nhập vượt hạn mức
- [UC-307](../../../docs/ca-su-dung.md#uc-307) Xem công nợ, ghi phiếu chi
- [UC-308](../../../docs/ca-su-dung.md#uc-308) Lập và gửi phiếu chuyển kho
- [UC-309](../../../docs/ca-su-dung.md#uc-309) Duyệt phiếu chuyển và xuất hàng
- [UC-310](../../../docs/ca-su-dung.md#uc-310) Nhận hàng chuyển đến
- [UC-311](../../../docs/ca-su-dung.md#uc-311) Kiểm kê
- [UC-312](../../../docs/ca-su-dung.md#uc-312) Duyệt chênh lệch kiểm kê
- [UC-313](../../../docs/ca-su-dung.md#uc-313) Xem sổ kho và đối soát
- [UC-314](../../../docs/ca-su-dung.md#uc-314) Tra cứu còn hàng ở đâu
- [UC-315](../../../docs/ca-su-dung.md#uc-315) Nhắc kiểm kê
- [UC-316](../../../docs/ca-su-dung.md#uc-316) Xem danh sách chờ duyệt

Nhập tồn đầu kỳ từ tệp: `Actions/NhapTonTuTep`, `Filament/Pages/NhapTonDauKyTuTep`.

## Mã đang chạy thuộc mô-đun này

Còn nằm ở chỗ cũ, tính từ `app/`:

- `Actions/ChiNhaCungCap.php`
- `Actions/ChonSanPham.php`
- `Actions/ChuyenKho.php`
- `Actions/GhiKho.php`
- `Actions/KiemKe.php`
- `Actions/NhapHang.php`
- `Actions/NhapTonDauKy.php`
- `Filament/Pages/ChonHang.php`
- `Filament/Pages/ConHang.php`
- `Filament/Pages/Concerns/ChonCuaHang.php`
- `Filament/Pages/MucTonToiThieu.php`
- `Filament/Pages/PhieuChoDuyet.php`
- `Filament/Resources/NhaCungCap/NhaCungCapResource.php`
- `Filament/Resources/NhaCungCap/Pages/CongNoNhaCungCap.php`
- `Filament/Resources/NhaCungCap/Pages/ManageNhaCungCap.php`
- `Filament/Resources/NhaCungCap/RelationManagers/PhieuChiRelationManager.php`
- `Filament/Resources/NhaCungCap/RelationManagers/PhieuNhapRelationManager.php`
- `Filament/Resources/PhieuChuyenKho/Pages/Concerns/LuuChuyenKho.php`
- `Filament/Resources/PhieuChuyenKho/Pages/CreatePhieuChuyenKho.php`
- `Filament/Resources/PhieuChuyenKho/Pages/EditPhieuChuyenKho.php`
- `Filament/Resources/PhieuChuyenKho/Pages/ListPhieuChuyenKho.php`
- `Filament/Resources/PhieuChuyenKho/Pages/ViewPhieuChuyenKho.php`
- `Filament/Resources/PhieuChuyenKho/PhieuChuyenKhoResource.php`
- `Filament/Resources/PhieuKiemKe/Pages/ListPhieuKiemKe.php`
- `Filament/Resources/PhieuKiemKe/Pages/XemPhieuKiemKe.php`
- `Filament/Resources/PhieuKiemKe/PhieuKiemKeResource.php`
- `Filament/Resources/PhieuNhapHang/Pages/Concerns/LapPhieu.php`
- `Filament/Resources/PhieuNhapHang/Pages/CreatePhieuNhapHang.php`
- `Filament/Resources/PhieuNhapHang/Pages/EditPhieuNhapHang.php`
- `Filament/Resources/PhieuNhapHang/Pages/ListPhieuNhapHang.php`
- `Filament/Resources/PhieuNhapHang/Pages/ViewPhieuNhapHang.php`
- `Filament/Resources/PhieuNhapHang/PhieuNhapHangResource.php`
- `Filament/Resources/SoKho/Pages/ListSoKho.php`
- `Filament/Resources/SoKho/SoKhoResource.php`
- `Filament/Resources/SoKho/Widgets/TonLechSoKho.php`
- `Models/BienDongKho.php`
- `Models/ChiTietPhieuChuyenKho.php`
- `Models/ChiTietPhieuKiemKe.php`
- `Models/ChiTietPhieuNhapHang.php`
- `Models/NhaCungCap.php`
- `Models/PhieuChiNhaCungCap.php`
- `Models/PhieuChuyenKho.php`
- `Models/PhieuKiemKe.php`
- `Models/PhieuNhapHang.php`
- `Models/TonKho.php`
- `Policies/BienDongKhoPolicy.php`
- `Policies/NhaCungCapPolicy.php`
- `Policies/PhieuChiNhaCungCapPolicy.php`
- `Policies/PhieuChuyenKhoPolicy.php`
- `Policies/PhieuKiemKePolicy.php`
- `Policies/PhieuNhapHangPolicy.php`
- `Support/ChoDuyet.php`
- `Support/DoiSoatKho.php`
- `Support/NhacKiemKe.php`
- `Support/TraCuuConHang.php`
