# Tasks

## 1. Dữ liệu (đã xong)

- [x] 1.1 Tệp thay đổi cơ sở dữ liệu `chi_tieu_thang` với cột ảo `nhan_vien_id_khoa`, kiểm bằng `php artisan test --filter=DatabaseSchemaTest`
- [x] 1.2 Cập nhật `docs/co-so-du-lieu.md` mục 4.9

## 2. Quyền

- [ ] 2.1 Thêm quyền `Dat:ChiTieuThang` vào `RoleSeeder` (vai trò Quản lý) và khai trong `config/filament-shield.php`, kiểm bằng `php artisan test --filter=ProductAdminTest` và `--filter=QuyenKhoTest` (không mất quyền khi lưu lại vai trò)

## 3. Máy chủ: đặt và chia chỉ tiêu

- [ ] 3.1 Thêm `ChiTieuThang` (lớp Eloquent, bảng `chi_tieu_thang`) ở `App\Modules\BaoCao\Models`
- [ ] 3.2 Thêm `BaoCaoBanHang::datChiTieuCuaHang()`: kiểm phạm vi đơn vị, upsert dòng chỉ tiêu cửa hàng; kiểm thử đặt trong phạm vi, ghi đè số cũ, từ chối ngoài phạm vi
- [ ] 3.3 Thêm `BaoCaoBanHang::chiaChiTieuChoNhanVien()`: kiểm nhân viên đang phân công tại đúng cửa hàng; kiểm thử chia hợp lệ, từ chối nhân viên ngoài phạm vi, không chặn khi tổng vượt chỉ tiêu cửa hàng

## 4. Máy chủ: đọc phần trăm đạt

- [ ] 4.1 Thêm `BaoCaoBanHang::phanTramDatCuaHang()`: `null` khi chưa đặt hoặc chỉ tiêu bằng 0, còn lại tính từ doanh thu đơn quầy; kiểm thử cả ba trường hợp
- [ ] 4.2 Thêm `BaoCaoBanHang::phanTramDatCuaNguoi()`: cộng dồn chỉ tiêu và doanh số mọi cửa hàng trong tháng; kiểm thử nhân viên một cửa hàng, nhân viên đổi cửa hàng giữa tháng, chưa có chỉ tiêu

## 5. Giao diện: đặt chỉ tiêu cho cửa hàng

- [ ] 5.1 Trang Filament `DatChiTieuCuaHang` (gọi `thiet-ke-chuc-nang` từ lúc khảo sát theo AGENTS.md): bảng cửa hàng trong phạm vi, cột nhập chỉ tiêu tháng hiện tại, lưu gọi `datChiTieuCuaHang`; gắn quyền `Dat:ChiTieuThang`
- [ ] 5.2 Kiểm thử Livewire: lưu chỉ tiêu hợp lệ, từ chối khi gửi mã đơn vị ngoài phạm vi, không có quyền thì bị cấm

## 6. Giao diện: chia chỉ tiêu cho nhân viên

- [ ] 6.1 Trang Filament `ChiaChiTieuNhanVien`: chọn cửa hàng trong phạm vi, bảng nhân viên đang phân công, cột nhập phần chia, hiện tổng đã chia so với chỉ tiêu cửa hàng, cảnh báo khi vượt nhưng vẫn lưu được
- [ ] 6.2 Kiểm thử Livewire: chia hợp lệ, cảnh báo khi vượt vẫn lưu, từ chối khi gửi mã nhân viên ngoài phạm vi, không có quyền thì bị cấm

## 7. Giao diện: phần trăm đạt ở "Doanh số của tôi"

- [ ] 7.1 Sửa `DoanhSoCuaToi` (BC-01): thêm khối % đạt cá nhân tháng này; quản lý có quyền `Dat:ChiTieuThang` thấy thêm % đạt của cửa hàng đang quản lý
- [ ] 7.2 Kiểm thử: nhân viên thấy % của mình, chưa có chỉ tiêu thì hiện rõ không phải số 0 gây hiểu nhầm, quản lý thấy thêm % cửa hàng

## 8. Kiểm chứng chung

- [ ] 8.1 Chạy `composer ci:check` (Pint, PHPStan, PHPUnit các tệp đã viết), lưu bằng chứng trước khi báo cáo

## Workflow follow-up

- Sau khi CON TỔNG duyệt và hợp nhất, chạy `openspec archive bc-02-chi-tieu-thang` rồi `openspec validate --all --strict`.
