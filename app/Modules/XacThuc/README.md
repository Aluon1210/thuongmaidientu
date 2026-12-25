# Mô-đun dùng chung: Xác thực

Đăng nhập, đăng xuất, đăng ký, đặt lại mật khẩu, xác thực hai lớp. Phần lớn do thư viện `Fortify` lo; mô-đun này chỉ giữ phần mình tự viết.

Lớp mới đặt trong `App\Modules\XacThuc`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `users` (chỉ khi đăng ký và đặt lại mật khẩu), `password_reset_tokens`, `passkeys`. Sửa thông tin, phân công, vai trò của tài khoản vẫn do [`Nen`](../Nen/README.md) ghi.

## Ca sử dụng

- [UC-101](../../../docs/ca-su-dung.md#uc-101) Đăng nhập, đăng xuất
- [UC-102](../../../docs/ca-su-dung.md#uc-102) Đặt lại mật khẩu
- [UC-103](../../../docs/ca-su-dung.md#uc-103) Bảo mật tài khoản
- [UC-503](../../../docs/ca-su-dung.md#uc-503) Đăng ký tài khoản

## Mã đang chạy thuộc mô-đun này

Còn nằm ở chỗ cũ, tính từ `app/`. Dời cùng lúc với `Nen`:

- `Actions/Fortify/CreateNewUser.php`
- `Actions/Fortify/ResetUserPassword.php`
- `Concerns/PasswordValidationRules.php`
- `Livewire/Actions/Logout.php`

`Providers/FortifyServiceProvider.php` ở lại `app/Providers`: Laravel nạp nhà cung cấp dịch vụ từ đó.
