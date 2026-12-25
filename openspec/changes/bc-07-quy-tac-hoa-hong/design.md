# Thiết kế

## Bảng `quy_tac_hoa_hong`

| Cột | Kiểu | Ghi chú |
|---|---|---|
| `id` | bigint | |
| `nhom_hang_id` | FK `nhom_hang`, cho trống | đúng một trong `nhom_hang_id`/`san_pham_id` có giá trị |
| `san_pham_id` | FK `san_pham`, cho trống | |
| `nhom_hang_id_khoa`, `san_pham_id_khoa` | cột ảo, `coalesce(..., 0)` | dùng cho chỉ mục không trùng, vì MariaDB coi hai `NULL` là khác nhau (giống `chi_tieu_thang`) |
| `kieu` | `phan_tram` hoặc `so_tien` | |
| `muc` | unsigned integer | xem "Đơn vị mức" bên dưới |
| `ap_dung_tu` | date | giờ Việt Nam |
| `nguoi_dat_id` | FK `users` | luôn là Chủ, kiểm ở máy chủ |
| `created_at`, `updated_at` | | |

**Chỉ mục không trùng:** `(nhom_hang_id_khoa, san_pham_id_khoa, ap_dung_tu)`.

**Đúng một trong hai đối tượng:** ràng buộc `CHECK ((nhom_hang_id IS NULL) != (san_pham_id IS NULL))` ở tầng cơ sở dữ liệu. MariaDB hỗ trợ `ALTER TABLE ... ADD CONSTRAINT ... CHECK` sau khi tạo bảng; SQLite (dùng khi kiểm thử) không hỗ trợ thêm ràng buộc bằng `ALTER TABLE`, nên tệp thay đổi cơ sở dữ liệu viết câu lệnh `CREATE TABLE` riêng cho SQLite có sẵn `CHECK` ngay từ lúc tạo bảng. Cả hai nhánh cùng cho ra một cấu trúc bảng; kiểm bằng `DatabaseSchemaTest` và một kiểm thử chèn vi phạm ràng buộc bị từ chối.

**Đơn vị mức (đề xuất):** `kieu = phan_tram` lưu theo **phần vạn** (`muc` / 100 = phần trăm, ví dụ `muc = 250` nghĩa là 2,50%), cho phép hai chữ số lẻ sau dấu phẩy mà không cần cột số thực; hợp lệ `0 ≤ muc ≤ 10000`. `kieu = so_tien` lưu đúng số đồng trên mỗi sản phẩm bán ra; hợp lệ `muc ≥ 0`. Hai giới hạn này kiểm ở tầng ứng dụng (Model), không phải ràng buộc cơ sở dữ liệu, vì phụ thuộc giá trị cột `kieu`.

## `App\Modules\BaoCao\Models\QuyTacHoaHong`

Giữ nguyên quy ước của mô-đun `BaoCao`: các lớp Eloquent (`ChiTieuThang`) đứng cạnh một lớp gom nghiệp vụ tĩnh (`BaoCaoBanHang`). Thẻ gọi thẳng `QuyTacHoaHong::mucCho(...)`, nên đặt các hàm tĩnh ngay trên Model này thay vì tách thêm một lớp `Support` cùng tên.

- `static function dat(User $nguoiDat, ?NhomHang $nhomHang, ?SanPham $sanPham, KieuHoaHong $kieu, int $muc, CarbonImmutable $apDungTu): self` — kiểm `$nguoiDat->isOwner()`, kiểm đúng một trong hai đối tượng, kiểm giới hạn mức theo `$kieu`, ném `AuthorizationException`/`InvalidArgumentException` khi sai; nếu không có lỗi mới `create()`.
- `static function mucCho(SanPham $sanPham, CarbonImmutable $ngay): MucHoaHong` — xem "Tránh dồn truy vấn" bên dưới.
- `static function hienHanhVaSapToi(NhomHang|SanPham $doiTuong): array{hien_hanh: ?self, sap_toi: ?self}` — cho màn hình đặt quy tắc xem mức đang áp dụng hôm nay và mức sắp tới (quy tắc có ngày áp dụng ở tương lai, nếu có).

`MucHoaHong` (readonly DTO ở `Support`): `kieu: KieuHoaHong`, `muc: int`; `KieuHoaHong` là enum `PhanTram`/`SoTien`.

### Tránh dồn truy vấn (`mucCho`)

BC-08 sẽ gọi `mucCho()` cho từng dòng đơn trong một lượt tính hoa hồng cả tháng, có thể hàng nghìn dòng. `mucCho()` nạp toàn bộ bảng `quy_tac_hoa_hong` (gộp theo đối tượng, sắp xếp mới nhất trước) và bảng cha-con của `nhom_hang` (cột `nhom_cha_id`) vào `Cache::store('array')` ở lần gọi đầu, mỗi loại một truy vấn; các lần gọi sau chỉ tra mảng trong bộ nhớ, không truy vấn thêm. Dùng kho nhớ `array` (không phải kho nhớ cấu hình trong `.env`) vì nó chỉ sống trong một tiến trình: tự hết khi lượt tính hoặc yêu cầu web kết thúc, và trong kiểm thử tự làm mới vì mỗi bài kiểm thử dựng lại ứng dụng. Model gọi `Cache::store('array')->forget(...)` trong sự kiện `created` để màn hình đặt quy tắc thấy mức mới ngay sau khi lưu, trong cùng tiến trình.

## Màn hình đặt quy tắc (Filament)

Trang mới `App\Modules\BaoCao\Filament\Pages\DatQuyTacHoaHong`: chọn nhóm hàng hoặc sản phẩm (hai ô, chỉ được điền một), kiểu, mức, ngày áp dụng; bảng bên dưới liệt kê nhóm hàng/sản phẩm cùng mức đang áp dụng hôm nay và mức sắp tới (nếu có). `canAccess()` dùng `Auth::user()?->isOwner() ?? false`, không thêm quyền Spatie mới (thẻ ghi rõ "chủ đặt", không mở cho vai trò khác). Theo kỹ năng `thiet-ke-chuc-nang`: màn hình đơn giản, không có luồng nhiều bước, thử ở 375px và màn hình máy tính.

## Không làm trong thẻ này

Tính hoa hồng cho đơn hàng thật (đọc `mucCho()` theo từng dòng `chi_tiet_don_hang`, chép lại mức lúc tính) thuộc BC-08. Hoa hồng theo bậc doanh số và xuất tệp không thuộc BC-07/BC-08 đã giao.
