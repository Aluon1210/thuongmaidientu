# Mô-đun 2: Sản phẩm

Nhóm hàng, sản phẩm, biến thể, giá, thuế suất, kho ảnh, in tem, nhập từ tệp.

Lớp mới đặt trong `App\Modules\SanPham`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `nhom_hang`, `san_pham`, `bien_the`, `san_pham_anh`, `anh`, `album_anh`, `media`.

## Ca sử dụng

- [UC-201](../../../docs/ca-su-dung.md#uc-201) Quản lý nhóm hàng
- [UC-202](../../../docs/ca-su-dung.md#uc-202) Tạo sản phẩm và biến thể
- [UC-203](../../../docs/ca-su-dung.md#uc-203) Sửa, đăng, hẹn giờ, ngừng bán
- [UC-204](../../../docs/ca-su-dung.md#uc-204) Quản lý kho ảnh và album
- [UC-205](../../../docs/ca-su-dung.md#uc-205) In tem mã vạch
- [UC-206](../../../docs/ca-su-dung.md#uc-206) Nhập sản phẩm và tồn từ tệp (`Actions/NhapTuTep`, `Filament/Pages/NhapSanPhamTuTep`; tồn ghi qua `NhapTonDauKy`)

## Mã đang chạy thuộc mô-đun này

Còn nằm ở chỗ cũ, tính từ `app/`:

- `Filament/Resources/AlbumAnh/AlbumAnhResource.php`
- `Filament/Resources/AlbumAnh/Pages/ManageAlbumAnh.php`
- `Filament/Resources/Anh/AnhResource.php`
- `Filament/Resources/Anh/Pages/ManageAnh.php`
- `Filament/Resources/NhomHang/NhomHangResource.php`
- `Filament/Resources/NhomHang/Pages/ManageNhomHang.php`
- `Filament/Resources/SanPham/Pages/Concerns/LuuSanPham.php`
- `Filament/Resources/SanPham/Pages/CreateSanPham.php`
- `Filament/Resources/SanPham/Pages/EditSanPham.php`
- `Filament/Resources/SanPham/Pages/InTem.php`
- `Filament/Resources/SanPham/Pages/ListSanPham.php`
- `Filament/Resources/SanPham/SanPhamResource.php`
- `Filament/Resources/SanPham/Schemas/SanPhamForm.php`
- `Filament/Resources/SanPham/Tables/SanPhamTable.php`
- `Models/AlbumAnh.php`
- `Models/Anh.php`
- `Models/BienThe.php`
- `Models/NhomHang.php`
- `Models/SanPham.php`
- `Policies/AlbumAnhPolicy.php`
- `Policies/AnhPolicy.php`
- `Policies/DanhMucPolicy.php`
- `Policies/NhomHangPolicy.php`
- `Policies/SanPhamPolicy.php`
- `Support/MoTaSanPham.php`
- `Support/ToHopBienThe.php`
