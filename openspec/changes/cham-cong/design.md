# Thiết kế chấm công

## Căn cứ và khảo sát

- Không dùng được CodeGraph (máy chủ không kết nối được), nên khảo sát bằng tìm kiếm văn bản và đọc mã. Hướng dẫn của kỹ năng `thiet-ke-chuc-nang` được áp dụng bằng cách đọc trực tiếp.
- `docs/phieu-viec.md` và `docs/ca-su-dung.md` không có thẻ hay ca sử dụng nào về chấm công. "Ca làm" (`ca_lam`, `App\Modules\BanTaiQuay\Actions\CaLamViec`) chỉ dùng để chốt két và cần quyền `BanTaiQuay:DonHang`.
- **Dùng lại được:**
  - `CaLamViec::mo` đã có mẫu "mỗi người một lượt đang mở": khóa dòng `users` bằng `lockForUpdate` rồi mới kiểm tra lượt đang mở. Chấm công làm theo đúng mẫu này.
  - `User::activeUnit()` và lớp kiểm tra `SetActiveOrgUnit` lấy cửa hàng đang làm. Nhánh `nhan-vien-cong-viec` đã gắn lớp này vào nhóm đường dẫn `/tai-khoan`.
  - Khối "Công việc của tôi" ở `resources/views/pages/⚡tai-khoan.blade.php`, có số liệu đọc từ `App\Modules\BanTaiQuay\Support\CongViecCuaToi`.
  - `spatie/laravel-activitylog` để ghi nhật ký lần sửa, giống hồ sơ nhân viên đang dùng.
  - Phạm vi đơn vị theo cây `org_units` (`_lft`, `_rgt`) như `OrgScopeTest` đang kiểm.
- **Nơi gọi bị tác động:** trang `/tai-khoan` (thêm nút), `AdminPanelProvider` (tự tìm trang của `Nen`), `RoleSeeder` (quyền mới), `tests/Unit/RanhGioiPhanHeTest.php` (README của `Nen` phải khai bảng `cham_cong`).

## Luồng thao tác

1. **Chấm công ở `/tai-khoan`** (dùng cả trên điện thoại). Khối "Công việc của tôi" có một nút lớn:
   - chưa vào làm: nút "Vào làm" kèm tên cửa hàng đang làm;
   - đang làm: dòng "Đang làm ở {cửa hàng} từ {HH:mm}" và nút "Tan làm".

   Bấm xong thì cập nhật tại chỗ và hiện thông báo. Nút bị khóa trong lúc gửi để tránh bấm hai lần. Gặp lỗi thì báo bằng tiếng Việt ngay dưới nút.
2. **Bảng công của tôi:** dưới khối có liên kết "Xem bảng công tháng" mở trang `/tai-khoan/cham-cong?thang=2026-12`, chọn được tháng. Bảng gồm các cột ngày, cửa hàng, vào, về, số giờ, dòng tổng ở cuối. Trên điện thoại mỗi lượt là một thẻ.
3. **Bảng công trong quản trị** (`/admin/bang-cong`, nhóm "Tổ chức"): quản lý chọn tháng và nhân viên trong phạm vi. Mỗi dòng có thao tác "Sửa giờ" mở hộp thoại gồm giờ vào, giờ về và lý do (bắt buộc).

## Dữ liệu

Bảng `cham_cong`, thuộc mô-đun `Nen`:

| Cột | Kiểu | Ghi chú |
|---|---|---|
| `id` | khóa chính | |
| `nhan_vien_id` | khóa ngoại `users` | |
| `don_vi_id` | khóa ngoại `org_units` | cửa hàng đang làm lúc bấm vào |
| `vao_luc` | thời điểm | giờ máy chủ, lưu giờ quốc tế |
| `ra_luc` | thời điểm, rỗng được | rỗng tức là chưa tan |
| `ip_vao`, `ip_ra` | chuỗi 45, rỗng được | để đối chiếu khi nghi chấm hộ |
| `created_at`, `updated_at` | | |

- Chỉ mục `(nhan_vien_id, ra_luc)` để tìm lượt đang mở, `(nhan_vien_id, vao_luc)` cho bảng công của một người, `(don_vi_id, vao_luc)` cho bảng công của quản lý.
- Không dùng khóa không trùng cho lượt đang mở, vì MariaDB không có chỉ mục có điều kiện. Làm như `CaLamViec::mo`: khóa dòng `users` trong giao dịch rồi mới kiểm tra.
- Lần sửa của quản lý ghi vào `activity_log` với giá trị cũ, giá trị mới và lý do, không thêm bảng riêng.
- Một lượt qua nửa đêm được tính vào ngày của giờ vào (theo giờ Việt Nam).
- Đang trước khi chạy thật nên viết thẳng tệp tạo bảng mới, không có dữ liệu cũ cần bổ sung. Quay lui bằng cách bỏ bảng.

## Quyền và phạm vi

- Vào làm và tan làm không cần quyền riêng. Chỉ cần tài khoản còn hoạt động và có phân công ở đơn vị đang làm. Tạm cho mọi loại đơn vị (cửa hàng, kho, văn phòng), xem câu hỏi 2.
- `ChamCong:Sua` cấp cho vai trò Quản lý và Chủ doanh nghiệp. Quy tắc phân quyền viết tay kiểm tra thêm việc nhân viên có phân công trong cây con của đơn vị đang làm, kiểm ở cả danh sách lẫn khi mở thẳng từng lượt.
- Nhân viên xem công của mình luôn lọc theo `Auth::id()` ở máy chủ, không nhận mã người từ đường dẫn.

## Hợp đồng

- `ChamCong::vao(User $nguoi, ?string $ip): ChamCongModel`: từ chối nếu không có phân công hoặc đang có lượt mở (`ValidationException` với khóa `cham_cong`).
- `ChamCong::ra(User $nguoi, ?string $ip): ChamCongModel`: từ chối nếu không có lượt mở.
- `ChamCong::sua(User $quanLy, int $luot, CarbonInterface $vao, ?CarbonInterface $ra, string $lyDo): ChamCongModel`: gọi `authorize`, kiểm tra `ra > vao` và lý do từ 3 đến 255 ký tự, ghi nhật ký.
- `BangCong::thang(int $nhanVienId, string $thang): array`: trả các lượt cùng tổng giờ và tổng ngày.

Trang `/tai-khoan` và trang quản trị chỉ gọi các hàm này.

## Câu hỏi chờ chủ chốt

1. **Chống chấm hộ:** chỉ ghi IP (mặc định trong thiết kế này), hay chỉ cho chấm khi máy nối mạng của cửa hàng, hay bắt quét mã QR dán tại quầy?
2. **Ai phải chấm công:** mọi nhân viên, hay chỉ người làm ở cửa hàng và kho (không gồm văn phòng)?
3. **Quên tan làm:** để lượt mở tới khi quản lý sửa (mặc định trong thiết kế này), hay tự đóng sau 16 giờ và đánh dấu "cần xem lại"?
4. **Đi muộn, về sớm:** có cần lịch xếp ca để so giờ không? Nếu cần thì tách thành thẻ riêng sau thay đổi này.
5. **Công và lương:** một công tính theo số giờ (ví dụ đủ 8 giờ) hay theo số ngày có chấm? Thay đổi này chỉ hiện giờ và ngày, chưa quy đổi ra công.

## Rủi ro

- Chỉ ghi IP thì không chặn được nhân viên nhờ người khác bấm hộ trên điện thoại của mình. Câu hỏi 1 xử lý việc này.
- Lượt quên tan làm làm sai tổng giờ cho tới khi quản lý sửa. Bảng công cần nêu rõ dòng "Chưa tan".

## Phê duyệt

Chưa duyệt. Cần chủ trả lời 5 câu hỏi trên và xác nhận bảng `cham_cong`, quyền `ChamCong:Sua` trước khi viết mã.
