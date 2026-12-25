# Mô-đun dùng chung: Xác thực

Đăng nhập, đăng xuất, đăng ký, đặt lại mật khẩu, xác thực hai lớp. Phần lớn do thư viện `Fortify` lo; mô-đun này chỉ giữ phần mình tự viết.

Lớp mới đặt trong `App\Modules\XacThuc`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `users` (chỉ khi đăng ký và đặt lại mật khẩu), `password_reset_tokens`, `passkeys`. Sửa thông tin, phân công, vai trò của tài khoản vẫn do [`Nen`](../Nen/README.md) ghi.

## Ca sử dụng

- [UC-101](../../../docs/ca-su-dung.md#uc-101) Đăng nhập, đăng xuất
- [UC-102](../../../docs/ca-su-dung.md#uc-102) Đặt lại mật khẩu
- [UC-103](../../../docs/ca-su-dung.md#uc-103) Bảo mật tài khoản
- [UC-503](../../../docs/ca-su-dung.md#uc-503) Đăng ký tài khoản

## Mã

Đã dời hết vào đây ngày 25/12/2026 (thẻ NM-09, đợt 1), không đổi hành vi. `Providers/FortifyServiceProvider.php` ở lại `app/Providers`: Laravel nạp nhà cung cấp dịch vụ từ đó.
