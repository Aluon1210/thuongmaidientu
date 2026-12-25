## Khảo sát

Máy chủ `codegraph` không kết nối được nên dùng tìm kiếm văn bản và phân tích tĩnh. Các nhánh khác không có gì riêng so với `main`, không có tệp sửa dở chạm phần này.

### Tệp dời

| Từ `app/` | Tới `app/Modules/KhachHang/` | Phải thêm `use` vì không còn chung thư mục |
|---|---|---|
| `Models/KhachHang.php` | `Models/` | `DonHang`, `OrgUnit`, `User` |
| `Support/LichSuMua.php` | `Support/` | `TraCuuHoaDon`, `DonCuaKhach` |
| `Support/TinNhan.php` | `Support/` | không |
| `Actions/XacMinhSoDienThoai.php` | `Actions/` | không |
| `Policies/KhachHangPolicy.php` | `Policies/` | không |
| `Filament/Resources/KhachHang/KhachHangResource.php` và 3 trang trong `Pages/` | cùng đường dẫn con | không |

### Nơi gọi phải sửa

- `app/Providers/AppServiceProvider.php`: `KhachHang` trong `morphMap`.
- `app/Providers/Filament/AdminPanelProvider.php`: thêm một dòng `discoverResources`.
- `config/filament-shield.php`: dòng `use` của `KhachHangResource`. Sót thì công cụ phân quyền hiểu sai danh sách quyền của khách hàng.
- `resources/views/pages/⚡tai-khoan.blade.php` và `resources/views/filament/partials/lich-su-mua.blade.php`. Phân tích tĩnh không soi hai tệp này.
- Kiểm thử: `KhachHangTest`, `KhachHangManHinhTest`, `tests/Tai/DoTaiTest.php` (bài đo tải, không chạy trong bộ thường).
- Tài liệu: `docs/api-contract.md` (dòng 520, 537), `docs/phan-he.md`, README chung và README của mô-đun.

## Quyết định

1. **`TinNhan` nằm trong `KhachHang`.** Hiện chỉ xác minh số dùng nó. Khi mô-đun khác cũng cần gửi tin (ví dụ báo đơn) thì chuyển sang `Nen`.
2. **`SoDienThoai`, `TraCuuHoaDon`, `DonCuaKhach` ở lại `app/Support`.** `SoDienThoai` dùng chung với đăng ký, giỏ hàng và đơn hàng; hai lớp kia thuộc phần đơn hàng, dời cùng `DonTrucTuyen`.
3. **Không khai báo quy tắc phân quyền bằng tay.** Laravel tìm thư mục `Policies` cạnh `Models` trước nên tự thấy; đã đo ở bản dời thử.
4. Giữ các quyết định của lần dời quầy: khai báo rõ từng mô-đun (không dùng dấu `*`), không để lớp thay thế ở chỗ cũ, giao diện Blade và kiểm thử ở nguyên chỗ, dùng `git mv`, lưu một phiên bản riêng.

## Quyền, dữ liệu, tương thích

- **Quyền:** tên quyền như `View:KhachHang` lấy theo tên ngắn của lớp nên không đổi. Không phải nạp lại vai trò.
- **Dữ liệu:** nhật ký lưu tên ngắn `khach_hang` nhờ `morphMap`. Không phải đổi dữ liệu.
- **Địa chỉ:** đã khai `$slug = 'khach-hang'`.
- **Mã xác minh đang chờ:** khóa bộ đệm không chứa tên lớp nên khách vẫn nhập được mã đã nhận.
- **Trang đang mở:** trang "Khách hàng" mở sẵn lúc cập nhật cần tải lại một lần.
- **Bộ đệm:** sau khi cập nhật chạy `composer dump-autoload`; máy có dùng bộ đệm của Laravel hoặc Filament thì chạy thêm `php artisan optimize:clear`.

## Đã thử trên bản sao tạm (25/12/2026)

- Tổng số đường dẫn trước và sau đều 130; ba địa chỉ, tên quyền, tên ngắn trong nhật ký và thứ tự trong nhóm thanh bên giống hệt.
- Quy tắc phân quyền áp dụng là `App\Modules\KhachHang\Policies\KhachHangPolicy`.
- 76 lượt kiểm thử của khách hàng, tài khoản, đặt hàng và phân quyền đạt. Phân tích tĩnh toàn bộ mã không lỗi.
- Chưa thử: toàn bộ kiểm thử, kiểm thử MariaDB, bấm thử trên trình duyệt.

## Rủi ro và cách phục hồi

| Rủi ro | Cách giữ |
|---|---|
| Mất quy tắc phân quyền: Filament cho phép mọi người khi không tìm thấy quy tắc, lộ số điện thoại của khách | Dời quy tắc cùng lúc với mô hình; kiểm thử đòi từ chối; bấm thử bằng tài khoản quản lý và thủ kho |
| Trang tài khoản của khách vỡ vì tệp Blade không được phân tích tĩnh | Tìm tên cũ trong toàn kho mã; mở trang và gửi mã thử |
| Thẻ KH hoặc hồ sơ `diem-thanh-vien-trang-tai-khoan` bắt đầu giữa chừng | Dời xong mới giao; ba con đưa nhánh lên `main` mới trước |

Phục hồi: hoàn tác một phiên bản duy nhất, không có dữ liệu phải sửa.

## Phê duyệt

- Yêu cầu: chủ nhắn "Lập thiết kế" ngày 25/12/2026.
- **Duyệt để viết mã:** chủ nhắn "Duyệt thiết kế" ngày 25/12/2026, gồm việc dời 9 tệp và lưu một phiên bản riêng trên máy, chưa đẩy lên GitHub.
