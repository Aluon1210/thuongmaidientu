# Mô-đun 7: Nội dung trang web

Bài viết, chuyên mục, tin tức, đánh giá, bình luận, trang chính sách, thẻ cho máy tìm kiếm.

Lớp mới đặt trong `App\Modules\NoiDung`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `bai_viet`, `chuyen_muc`, `bai_viet_chuyen_muc`, `danh_gia`, `binh_luan`.

## Ca sử dụng

- [UC-701](../../../docs/ca-su-dung.md#uc-701) Soạn và đăng bài, trang tĩnh
- [UC-702](../../../docs/ca-su-dung.md#uc-702) Quản lý chuyên mục
- [UC-703](../../../docs/ca-su-dung.md#uc-703) Đọc tin tức
- [UC-704](../../../docs/ca-su-dung.md#uc-704) Gửi đánh giá sản phẩm
- [UC-705](../../../docs/ca-su-dung.md#uc-705) Duyệt và trả lời đánh giá
- [UC-706](../../../docs/ca-su-dung.md#uc-706) Bình luận dưới tin tức (chưa làm)
- [UC-707](../../../docs/ca-su-dung.md#uc-707) Đọc trang chính sách (chưa làm)
- [UC-708](../../../docs/ca-su-dung.md#uc-708) Lập chỉ mục trang web

## Mã đang chạy thuộc mô-đun này

Còn nằm ở chỗ cũ, tính từ `app/`:

- `Actions/GuiDanhGia.php`
- `Actions/KiemDuyetNoiDung.php`
- `Actions/LuuBaiViet.php`
- `Concerns/DangLenWeb.php`
- `Filament/Forms/KhungSoan.php`
- `Filament/Forms/Plugins/KeoThaKhoi.php`
- `Filament/Resources/BaiViet/BaiVietResource.php`
- `Filament/Resources/BaiViet/Pages/Concerns/LuuBaiVietForm.php`
- `Filament/Resources/BaiViet/Pages/CreateBaiViet.php`
- `Filament/Resources/BaiViet/Pages/EditBaiViet.php`
- `Filament/Resources/BaiViet/Pages/ListBaiViet.php`
- `Filament/Resources/BaiViet/Schemas/BaiVietForm.php`
- `Filament/Resources/ChuyenMuc/ChuyenMucResource.php`
- `Filament/Resources/ChuyenMuc/Pages/ManageChuyenMuc.php`
- `Filament/Resources/DanhGia/DanhGiaResource.php`
- `Filament/Resources/DanhGia/Pages/ListDanhGia.php`
- `Http/Controllers/MayTimKiemController.php`
- `Http/Controllers/TinTucController.php`
- `Http/Middleware/ChanLapChiMuc.php`
- `Models/BaiViet.php`
- `Models/ChuyenMuc.php`
- `Models/DanhGia.php`
- `Policies/BaiVietPolicy.php`
- `Policies/ChuyenMucPolicy.php`
- `Policies/DanhGiaPolicy.php`
- `Support/ChanGuiRac.php`
- `Support/NoiDungBaiViet.php`
- `Support/TheSeo.php`
- `Support/TinTuc.php`
