# Design

## Context

BC-01 đã có `App\Modules\BaoCao\Support\BaoCaoBanHang` làm nơi tính doanh số: `theoNguoiBan()` (doanh số từng người bán), `donHoanThanh()`/`donHoanThanhTrongKhoang()` (đơn tại quầy đã hoàn thành theo kỳ), và hai trang Filament `DoanhSoCuaToi` (nhân viên tự xem) và `DoanhSoNhanVien` (quản lý xem bảng theo nhân viên trong phạm vi, đã lọc theo `OrgUnit::queryVisibleTo`). BC-02 cần thêm dữ liệu chỉ tiêu và ghép % đạt vào đúng hai trang này mà không viết cách cộng doanh số thứ hai (xem `proposal.md` - Why).

## Goals / Non-Goals

- Mục tiêu: đặt/chia/đọc % đạt chỉ dùng `BaoCaoBanHang`; phạm vi đơn vị/nhân viên kiểm ở máy chủ cho cả lúc hiện danh sách lẫn lúc lưu.
- Không làm: chỉ tiêu theo nhóm hàng, thưởng tự động, chỉ tiêu theo tuần hoặc quý.

## Decisions

### Bảng `chi_tieu_thang` và khóa không trùng với cột trống

Một dòng chỉ tiêu có thể là của cả cửa hàng (`nhan_vien_id` để trống) hoặc của một nhân viên tại cửa hàng đó (`nhan_vien_id` có giá trị). MariaDB không chặn hai dòng `NULL` trùng nhau trong chỉ mục không trùng, nên bảng có thêm cột ảo (`virtualAs`) `nhan_vien_id_khoa` bằng `coalesce(nhan_vien_id, 0)` và đặt chỉ mục không trùng trên `(thang, don_vi_id, nhan_vien_id_khoa)`. Đã viết ở tệp thay đổi cơ sở dữ liệu `2026_12_25_130000_tao_bang_chi_tieu_thang` và kiểm thử ở `DatabaseSchemaTest`.

Lựa chọn khác đã bỏ: hai bảng riêng (`chi_tieu_cua_hang`, `chi_tieu_nhan_vien`) — bỏ vì tăng số bảng cho cùng một khái niệm, trong khi cột ảo xử lý gọn ở một bảng.

### Đặt và chia chỉ tiêu qua `BaoCaoBanHang`

Thêm các phương thức tĩnh:
- `BaoCaoBanHang::datChiTieuCuaHang(User $nguoiDat, OrgUnit $donVi, CarbonImmutable $thang, int $soTien): void` — kiểm `$donVi` nằm trong `OrgUnit::queryVisibleTo($nguoiDat)` rồi `upsert` dòng `nhan_vien_id` null.
- `BaoCaoBanHang::chiaChiTieuChoNhanVien(User $nguoiChia, OrgUnit $donVi, User $nhanVien, CarbonImmutable $thang, int $soTien): void` — kiểm `$donVi` trong phạm vi và `$nhanVien` có phân công đang làm tại `$donVi` (dùng lại `User::scopeStaffVisibleTo`), rồi `upsert` dòng có `nhan_vien_id`. Không tự chặn khi tổng vượt chỉ tiêu cửa hàng; trang gọi hàm đọc tổng đã chia để tự hiện cảnh báo trước khi gọi hàm này.
- `BaoCaoBanHang::phanTramDatCuaHang(OrgUnit $donVi, CarbonImmutable $thang): ?float` — `null` khi chưa đặt chỉ tiêu hoặc chỉ tiêu bằng 0 (trang tự hiện "chưa đặt chỉ tiêu" hay "chỉ tiêu bằng 0" tuỳ dữ liệu đọc thêm); còn lại trả phần trăm theo doanh thu đơn quầy của `$donVi` trong `$thang` (dùng `donHoanThanh`/`donHoanThanhTrongKhoang` đã có, lọc `kenh = 'tai_quay'` và `don_vi_id`).
- `BaoCaoBanHang::phanTramDatCuaNguoi(User $nguoi, CarbonImmutable $thang): ?float` — tổng `so_tien` mọi dòng `chi_tieu_thang` của `$nguoi` trong `$thang` (có thể nhiều cửa hàng) so với tổng doanh số cá nhân của `$nguoi` trong `$thang` qua `theoNguoiBan()` đã có (không lọc `don_vi_id`, đúng quy tắc "doanh số cá nhân cộng dồn").

Lựa chọn khác đã bỏ: tính % ngay trong trang Filament bằng truy vấn riêng — bỏ vì card ghi "Chỉ gọi: `BaoCaoBanHang`", và để không có hai nơi tính doanh số khác nhau.

### Quyền

Một quyền `Dat:ChiTieuThang`, gắn cho vai trò Quản lý (giống `ChamCong:Sua`, `View:DoanhSoTheoNguoiBan`). Không thêm vai trò mới: "cấp trên" và "quản lý cửa hàng" chỉ khác cấp đơn vị đang phụ trách, phạm vi đã do `OrgUnit::queryVisibleTo` quyết định. Khai thêm trong `config/filament-shield.php` để không mất quyền khi lưu lại vai trò ở màn hình Vai trò (bài học từ BC-01).

### Hai màn hình

- `DatChiTieuCuaHang` (trang Filament mới): bảng cửa hàng trong phạm vi người xem, cột nhập chỉ tiêu tháng hiện tại, nút lưu gọi `datChiTieuCuaHang`.
- `ChiaChiTieuNhanVien` (trang Filament mới): chọn một cửa hàng trong phạm vi, bảng nhân viên đang phân công tại đó, cột nhập phần chia, hiện tổng đã chia và chỉ tiêu cửa hàng để so sánh, cảnh báo (không chặn) khi tổng vượt.
- `DoanhSoCuaToi` (sửa, BC-01): thêm khối % đạt tháng này — nhân viên luôn thấy % của mình; quản lý xem thêm % đạt của cửa hàng đang quản lý (khi có quyền `Dat:ChiTieuThang`).

## Risks / Trade-offs

- [Người đổi tên cửa hàng/nhân viên giữa lúc đặt và lúc chia] → không ảnh hưởng vì dữ liệu trỏ theo khóa ngoại, không theo tên.
- [Chọn sai đơn vị khi đặt chỉ tiêu] → đặt lại ghi đè, không cần xoá tay; màn hình hiện số đang có để người dùng tự đối chiếu trước khi lưu.

## Migration Plan

Tệp thay đổi cơ sở dữ liệu chỉ thêm bảng mới, không sửa bảng cũ, chạy độc lập trên `khoinghiep`. Không cần bước quay lui đặc biệt ngoài `down()` xoá bảng.
