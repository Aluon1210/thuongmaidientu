# Mô-đun 1: Nền: tổ chức, tài khoản, quyền

Cây đơn vị, tài khoản, vai trò, phân công, quy tắc duyệt, mã PIN, cài đặt và hàm dùng chung.

Lớp mới đặt trong `App\Modules\Nen`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `org_units`, `users`, `roles`, `permissions`, `model_has_roles`, `settings`, `notifications`, `activity_log`.

## Ca sử dụng

- [UC-101](../../../docs/ca-su-dung.md#uc-101) Đăng nhập, đăng xuất
- [UC-102](../../../docs/ca-su-dung.md#uc-102) Đặt lại mật khẩu
- [UC-103](../../../docs/ca-su-dung.md#uc-103) Bảo mật tài khoản
- [UC-104](../../../docs/ca-su-dung.md#uc-104) Chọn nơi đang làm
- [UC-105](../../../docs/ca-su-dung.md#uc-105) Quản lý cây đơn vị
- [UC-106](../../../docs/ca-su-dung.md#uc-106) Gắn cửa hàng vào tỉnh
- [UC-107](../../../docs/ca-su-dung.md#uc-107) Quản lý nhân viên
- [UC-108](../../../docs/ca-su-dung.md#uc-108) Phân công nhân viên
- [UC-109](../../../docs/ca-su-dung.md#uc-109) Quản lý vai trò và quyền
- [UC-110](../../../docs/ca-su-dung.md#uc-110) Đặt mã PIN duyệt
- [UC-111](../../../docs/ca-su-dung.md#uc-111) Cài đặt vận hành
- [UC-112](../../../docs/ca-su-dung.md#uc-112) Xem và sửa thông tin của mình

## Mã đang chạy thuộc mô-đun này

Còn nằm ở chỗ cũ, tính từ `app/`:

- `Actions/Fortify/CreateNewUser.php`
- `Actions/Fortify/ResetUserPassword.php`
- `Actions/MaPin.php`
- `Actions/QuyTacDuyet.php`
- `Concerns/PasswordValidationRules.php`
- `Concerns/ProfileValidationRules.php`
- `Enums/OrgUnitType.php`
- `Filament/Pages/ManageBusinessSettings.php`
- `Filament/Resources/OrgUnits/OrgUnitResource.php`
- `Filament/Resources/OrgUnits/Pages/CreateOrgUnit.php`
- `Filament/Resources/OrgUnits/Pages/EditOrgUnit.php`
- `Filament/Resources/OrgUnits/Pages/ListOrgUnits.php`
- `Filament/Resources/OrgUnits/Schemas/OrgUnitForm.php`
- `Filament/Resources/OrgUnits/Tables/OrgUnitsTable.php`
- `Filament/Resources/Users/Pages/CreateUser.php`
- `Filament/Resources/Users/Pages/EditUser.php`
- `Filament/Resources/Users/Pages/ListUsers.php`
- `Filament/Resources/Users/Schemas/UserForm.php`
- `Filament/Resources/Users/Tables/UsersTable.php`
- `Filament/Resources/Users/UserResource.php`
- `Http/Controllers/Controller.php`
- `Http/Controllers/SwitchActiveOrgUnitController.php`
- `Http/Middleware/SecurityHeaders.php`
- `Http/Middleware/SetActiveOrgUnit.php`
- `Livewire/Actions/Logout.php`
- `Models/OrgUnit.php`
- `Models/Role.php`
- `Models/StaffAssignment.php`
- `Models/User.php`
- `Policies/OrgUnitPolicy.php`
- `Policies/RolePolicy.php`
- `Policies/UserPolicy.php`
- `Providers/AppServiceProvider.php`
- `Providers/Filament/AdminPanelProvider.php`
- `Providers/FortifyServiceProvider.php`
- `Settings/BusinessSettings.php`
- `Support/SoDienThoai.php`
