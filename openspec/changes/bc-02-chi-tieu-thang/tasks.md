# Tasks

## 1. Dữ liệu (đã xong)

- [x] 1.1 Tệp thay đổi cơ sở dữ liệu `chi_tieu_thang` với cột ảo `nhan_vien_id_khoa`, kiểm bằng `php artisan test --filter=DatabaseSchemaTest`
- [x] 1.2 Cập nhật `docs/co-so-du-lieu.md` mục 4.9

## 2. Quyền (đã xong)

- [x] 2.1 Thêm quyền `Dat:ChiTieuThang` vào `RoleSeeder` (vai trò Quản lý) và khai trong `config/filament-shield.php`, kiểm bằng `php artisan test --filter=ProductAdminTest` và `--filter=QuyenKhoTest` (không mất quyền khi lưu lại vai trò)

## 3. Máy chủ: đặt và chia chỉ tiêu (đã xong)

- [x] 3.1 Thêm `ChiTieuThang` (lớp Eloquent, bảng `chi_tieu_thang`) ở `App\Modules\BaoCao\Models`
- [x] 3.2 Thêm `BaoCaoBanHang::datChiTieuCuaHang()`: kiểm cả quyền `Dat:ChiTieuThang` và phạm vi (người đang phân công ở đơn vị **cấp trên thật sự** của cửa hàng, hoặc chủ), upsert dòng chỉ tiêu cửa hàng; kiểm thử cấp chuỗi đặt được cho cửa hàng trong chuỗi, không đặt được cho chuỗi khác, quản lý chính cửa hàng đó gọi thẳng máy chủ bị từ chối, đúng phạm vi nhưng thiếu quyền (vai trò khác) vẫn bị từ chối, ghi đè số cũ không tạo dòng mới
- [x] 3.3 Thêm `BaoCaoBanHang::chiaChiTieuChoNhanVien()`: kiểm cả quyền `Dat:ChiTieuThang` và `$donVi` trong `queryVisibleTo`, nhân viên đang phân công tại đúng cửa hàng (được phép là chính người chia); kiểm thử chia hợp lệ, quản lý chia cho chính mình, từ chối nhân viên ngoài phạm vi, đúng phạm vi nhưng thiếu quyền vẫn bị từ chối, không chặn khi tổng vượt chỉ tiêu cửa hàng (cảnh báo nhưng vẫn lưu)
- [x] 3.4 `upsertChiTieu` dùng một lệnh `DB::table()->upsert()` theo khóa `thang, don_vi_id, nhan_vien_id_khoa` (không đọc-rồi-ghi qua hai bước); kiểm thử hai tiến trình thật cùng lưu một tổ hợp cùng lúc chỉ còn một dòng, chạy trên MariaDB (`ChiTieuThangCungLucTest`)

## 4. Máy chủ: đọc phần trăm đạt (đã xong)

- [x] 4.1 Thêm `BaoCaoBanHang::phanTramDat()` cùng `chiTieuCuaHang()`/`doanhThuCuaHangThang()`: `null` khi chưa đặt hoặc chỉ tiêu bằng 0, còn lại tính từ doanh thu cả tháng của cửa hàng (gồm đơn quầy và đơn trực tuyến do cửa hàng đó xử lý); kiểm thử cả ba trường hợp, cộng kiểm thử có cả hai loại đơn và một đơn trả hàng số âm
- [x] 4.2 Thêm `BaoCaoBanHang::chiTieuCuaNguoi()`/`doanhSoCaNhanThang()`: cộng dồn chỉ tiêu và doanh số mọi cửa hàng trong tháng; kiểm thử nhân viên một cửa hàng, nhân viên đổi cửa hàng giữa tháng, chưa có chỉ tiêu

## 5. Giao diện: đặt chỉ tiêu cho cửa hàng (đã xong)

- [x] 5.1 Trang Filament `DatChiTieuCuaHang` (đã gọi `thiet-ke-chuc-nang` từ lúc khảo sát theo AGENTS.md): bảng cửa hàng trong phạm vi, ô nhập chỉ tiêu tháng hiện tại dùng `integer()->maxValue(...)` (giống `CongNoNhaCungCap`), lưu gọi `datChiTieuCuaHang`; gắn quyền `Dat:ChiTieuThang`
- [x] 5.2 Kiểm thử Livewire: lưu chỉ tiêu hợp lệ, không có quyền thì bị cấm (từ chối mã đơn vị ngoài phạm vi đã kiểm ở tầng máy chủ trong `ChiTieuThangTest`)

## 6. Giao diện: chia chỉ tiêu cho nhân viên (đã xong)

- [x] 6.1 Trang Filament `ChiaChiTieuNhanVien`: chọn cửa hàng trong phạm vi, bảng nhân viên đang phân công (và cả người đã chuyển đi nhưng còn phần chia tại cửa hàng này, đánh dấu "đã chuyển khỏi cửa hàng", không chia thêm được), ô nhập phần chia dùng `integer()->maxValue(...)`, hiện tổng đã chia so với chỉ tiêu cửa hàng, cảnh báo khi vượt nhưng vẫn lưu được
- [x] 6.2 Kiểm thử Livewire: chia hợp lệ, cảnh báo khi vượt vẫn lưu, không có quyền thì bị cấm (từ chối mã nhân viên ngoài phạm vi đã kiểm ở tầng máy chủ trong `ChiTieuThangTest`)

## 7. Giao diện: phần trăm đạt ở "Doanh số của tôi" (đã xong)

- [x] 7.1 Sửa `DoanhSoCuaToi` (BC-01): thêm khối % đạt cá nhân tháng này; quản lý có quyền `Dat:ChiTieuThang` và đang quản lý một cửa hàng thấy thêm % đạt của cửa hàng đó
- [x] 7.2 Kiểm thử: nhân viên thấy % của mình, chưa có chỉ tiêu thì hiện rõ không phải số 0 gây hiểu nhầm, quản lý thấy thêm % cửa hàng

## 8. Kiểm chứng chung

- [ ] 8.1 Chạy `composer ci:check` (Pint, PHPStan, PHPUnit các tệp đã viết), lưu bằng chứng trước khi báo cáo

## Workflow follow-up

- Sau khi CON TỔNG duyệt và hợp nhất, chạy `openspec archive bc-02-chi-tieu-thang` rồi `openspec validate --all --strict`.
