# Thiết kế

## Bối cảnh

- Nhân viên và khách có tài khoản trên trang web cùng nằm trong bảng `users` (khách nối qua `khach_hang.tai_khoan_id`). Nhân viên khác khách ở chỗ có ít nhất một phân công trong `model_has_roles`.
- `users` hiện có `name`, `email`, `password`, `ma_pin` (mã PIN duyệt, đã băm), `is_active` và các cột đăng nhập hai lớp.
- Màn hình Nhân viên (`app/Filament/Resources/Users/`) gồm phần "Tài khoản" và "Phân công". Quy tắc phân quyền `UserPolicy`: sửa nhân viên cần quyền `Update:User` và `canManageStaff()`; chỉ xem cần `View:User` (vai trò Kế toán). Màn hình không có trang xem riêng, nên người chỉ có quyền xem chỉ thấy danh sách.
- Trang hồ sơ cá nhân là trang Livewire `resources/views/pages/settings/⚡profile.blade.php`, đường dẫn `profile.edit` (`/settings/profile`).
- Nhật ký thay đổi của `User` chỉ ghi `name`, `email`, `is_active` (`getActivitylogOptions()`).
- Quy ước ở `docs/co-so-du-lieu.md`: thay đổi về sau chỉ thêm bảng hoặc thêm cột cho phép trống.

## Mục tiêu và ngoài phạm vi

**Mục tiêu:** mỗi nhân viên có mã nhân viên không trùng và có thể có số CCCD; CCCD được bảo vệ khi lưu và chỉ người cần mới thấy; nhân viên tự xem được hồ sơ của mình.

**Ngoài phạm vi:** các thông tin liệt kê trong mục ngoài phạm vi của `proposal.md`; trang xem riêng cho người chỉ có quyền xem; tìm theo số CCCD.

## Quyết định

### 1. Thêm cột vào `users`, không tạo bảng hồ sơ riêng

Bốn cột cho phép trống trên `users`, như đã làm với `ma_pin`. Tài khoản khách để trống các cột này. Bảng riêng nối 1–1 cũng được, nhưng phải thêm lớp dữ liệu, quan hệ và cách lưu biểu mẫu qua quan hệ, trong khi chỉ có 4 cột. Khi hồ sơ lớn dần (liên lạc, ngày vào làm…) vẫn thêm cột cho phép trống được.

### 2. Mã nhân viên điền sẵn, sửa được, không trùng

- Cột `ma_nhan_vien` dài tối đa 20 ký tự, không trùng, cho phép trống ở cơ sở dữ liệu (cho tài khoản khách). Biểu mẫu Nhân viên bắt buộc nhập.
- Khi tạo nhân viên, ô mã điền sẵn `NV` + (số thứ tự tài khoản lớn nhất hiện có + 1), đủ 4 chữ số. Đây chỉ là gợi ý: nếu trùng với mã ai đó đã đặt tay thì biểu mẫu báo trùng để người tạo sửa; cơ sở dữ liệu vẫn chặn trùng nếu hai người lưu cùng lúc.
- Nhân viên nghỉ việc giữ nguyên mã, không cấp lại mã đó cho người khác.

### 3. Mã hóa số CCCD khi lưu

- Cột `so_cccd` kiểu văn bản, dùng kiểu ép `encrypted` có sẵn của Laravel (mã hóa bằng `APP_KEY`). Bản sao cơ sở dữ liệu bị lộ không làm lộ số CCCD.
- Đổi lại: không đặt chỉ mục không trùng và không tìm được theo số CCCD. Chấp nhận vì chưa có nhu cầu tìm theo CCCD.
- `ngay_cap_cccd` kiểu ngày, `noi_cap_cccd` chuỗi tối đa 255 ký tự, lưu bình thường.
- Kiểm tra đầu vào ở biểu mẫu: số CCCD đúng 12 chữ số; ngày cấp không sau hôm nay. Cả ba ô không bắt buộc.

### 4. Ai thấy CCCD

- Phần "Hồ sơ" (mã nhân viên và CCCD) nằm trong biểu mẫu tạo và sửa nhân viên. Biểu mẫu chỉ mở được khi có quyền tạo hoặc sửa nhân viên đó, nên không cần thêm quyền mới: quản lý thấy CCCD của nhân viên mình quản lý, chủ thấy tất cả, Kế toán (chỉ xem) không thấy.
- Khi người dùng mở chính mình trong màn hình Nhân viên, các ô hồ sơ bị khóa, giống ô "Đang làm việc" và phần phân công hiện nay. Kể cả chủ: hồ sơ của chủ do một chủ khác sửa.
- Danh sách nhân viên thêm cột mã nhân viên (tìm và sắp xếp được), không có cột CCCD.
- Nhật ký thay đổi thêm `ma_nhan_vien`, không thêm các cột CCCD.

### 5. Nhân viên tự xem trên trang hồ sơ cá nhân

Trang `/settings/profile` thêm một khối chỉ đọc hiện mã nhân viên, số CCCD, ngày cấp, nơi cấp. Khối này chỉ hiện khi tài khoản có mã nhân viên, nên khách không thấy. Biểu mẫu sửa tên và email của trang giữ nguyên, không nhận các trường hồ sơ.

### 6. Cấp mã cho nhân viên đang có ngay trong tệp thay đổi cơ sở dữ liệu

Sau khi thêm cột, tệp thay đổi duyệt các tài khoản có phân công và gán `NV` + số thứ tự tài khoản đủ 4 chữ số. Việc gán viết bằng PHP (không dùng hàm SQL riêng của MariaDB) để chạy được cả trên SQLite của kiểm thử. Số thứ tự tài khoản không trùng nên mã cấp ra không trùng. Dữ liệu mẫu (`DemoOrgSeeder`) gán mã theo cùng cách.

## Danh sách cột

Bảng `users`, thêm sau `ma_pin`:

| Cột | Kiểu | Trống | Ràng buộc |
|---|---|---|---|
| `ma_nhan_vien` | chuỗi 20 | có | không trùng |
| `so_cccd` | văn bản | có | lưu dạng mã hóa |
| `ngay_cap_cccd` | ngày | có | |
| `noi_cap_cccd` | chuỗi 255 | có | |

Không có khóa ngoại mới, không đổi cột cũ.

## Điểm vào bị tác động

| Điểm vào | Thay đổi |
|---|---|
| `UserForm` (tạo, sửa nhân viên) | Thêm phần "Hồ sơ": mã nhân viên (bắt buộc, không trùng, điền sẵn khi tạo), số CCCD, ngày cấp, nơi cấp. Lỗi hiện ngay dưới ô, không lưu gì. Không đổi đường dẫn, không đổi quy tắc phân quyền. |
| `UsersTable` | Thêm cột mã nhân viên. |
| `User` | Thêm 4 cột vào danh sách được gán; kiểu ép `encrypted` cho `so_cccd`, `date` cho `ngay_cap_cccd`; thêm `ma_nhan_vien` vào nhật ký thay đổi. |
| Trang `profile.edit` | Thêm khối chỉ đọc. Đường dẫn và lớp kiểm tra yêu cầu giữ nguyên. |
| `DemoOrgSeeder` | Gán mã cho nhân viên mẫu. |

## Dữ liệu hiện có, quay lui và rủi ro

- **Dữ liệu hiện có:** chỉ thêm cột cho phép trống; nhân viên đang có phân công được cấp mã ngay khi chạy tệp thay đổi.
- **Quay lui:** `down()` bỏ chỉ mục không trùng rồi bỏ 4 cột. Quay lui làm mất mã nhân viên và CCCD đã nhập; chạy lại thì mã được cấp lại theo số thứ tự tài khoản, CCCD phải nhập lại.
- **Rủi ro mất khóa mã hóa:** mất hoặc đổi `APP_KEY` thì không đọc lại được số CCCD, và trang nào đọc cột này sẽ báo lỗi. Cách giảm: sao lưu `APP_KEY` cùng cơ sở dữ liệu; khi cần đổi khóa thì đưa khóa cũ vào `APP_PREVIOUS_KEYS` để Laravel vẫn giải mã được.
- **Rủi ro kiểm thử cũ:** kiểm thử tạo nhân viên qua biểu mẫu sẽ phải có mã nhân viên. Ô điền sẵn mã nên phần lớn không phải sửa; kiểm thử nào bị lỗi thì thêm mã vào dữ liệu nhập.

## Phê duyệt

| | |
|---|---|
| **Người duyệt** | Chủ doanh nghiệp (người yêu cầu) |
| **Câu trả lời đã có (23/12/2026)** | Hồ sơ gồm mã nhân viên và số CCCD (số, ngày cấp, nơi cấp); không lưu liên lạc, ngày vào làm, ảnh, tài khoản ngân hàng, liên hệ khẩn cấp; nhân viên tự xem, không tự sửa |
| **Nội dung trình duyệt** | `proposal.md`, `specs/ho-so-nhan-vien/spec.md`, `design.md`, `tasks.md` của thay đổi `ho-so-nhan-vien`, bản ngày 23/12/2026 |
| **Trạng thái** | Đã duyệt ngày 23/12/2026 |
| **Tham chiếu xác nhận** | Chủ doanh nghiệp trả lời "Duyệt, bắt đầu viết" trong cuộc trao đổi, sau khi xem bản trình duyệt |

## Kết quả kiểm tra (23/12/2026)

| Kiểm tra | Kết quả |
|---|---|
| `php artisan migrate` trên MariaDB | Thêm 4 cột và chỉ mục `users_ma_nhan_vien_unique`; 8 tài khoản có phân công nhận mã `NV0001`–`NV0008` |
| `php artisan migrate:rollback --step=1` rồi `php artisan migrate` | Gỡ hết 4 cột, chạy lại được |
| `php artisan migrate:fresh --seed` (cơ sở dữ liệu chỉ có dữ liệu mẫu: 8 tài khoản, 11 đơn vị, 0 sản phẩm) | Thành công; 8 tài khoản, không tài khoản nào thiếu mã |
| `php artisan test --filter=StaffProfileTest` và kiểm thử trùng mã trong `DatabaseSchemaTest` | 9 kiểm thử đạt |
| `composer ci:check` | Pint đạt, PHPStan 0 lỗi, 97 kiểm thử đạt (343 khẳng định); `OrgScopeTest` không phải sửa vì ô mã được điền sẵn |
| Trình duyệt, tài khoản chủ mẫu | Danh sách Nhân viên có cột "Mã NV"; biểu mẫu sửa nhân viên có phần "Hồ sơ"; trang `/settings/profile` hiện khối "Hồ sơ nhân viên" với mã `NV0001` |

**Chưa kiểm tra tự động:** việc cấp mã cho nhân viên cũ trong tệp thay đổi chỉ kiểm tra bằng tay trên MariaDB (dòng đầu bảng trên), vì kiểm thử chạy trên cơ sở dữ liệu trống. Trang hồ sơ cá nhân trong khung trình duyệt của ứng dụng hiện thiếu kiểu dáng do khung đó không tải được tài nguyên từ máy chủ Vite đang chạy (`public/hot`); nội dung khối đã kiểm tra bằng văn bản trang và bằng kiểm thử.
