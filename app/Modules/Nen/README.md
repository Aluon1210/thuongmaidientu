# Mô-đun 1: Nền: tổ chức, tài khoản, quyền

Cây đơn vị, tài khoản, vai trò, phân công, quy tắc duyệt, cài đặt và hàm dùng chung.

Lớp mới đặt trong `App\Modules\Nen`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `org_units`, `users`, `roles`, `permissions`, `model_has_roles`, `settings`, `notifications`, `activity_log`, `cham_cong`, `luot_truy_cap`, `lenh_chan_ip` (giám sát truy cập, VH-11), `don_hang` (chỉ `User::booted()` gỡ `nguoi_tao_id` của đơn web khi xóa tài khoản; lẫn ranh giới có sẵn, lộ ra khi dời `User` vào đây — NM-09 đợt 2, chưa sửa nghiệp vụ, đã báo CON TỔNG).

## Ca sử dụng

Đăng nhập, đăng ký, mật khẩu (UC-101 đến UC-103, UC-503) thuộc [`XacThuc`](../XacThuc/README.md).


- [UC-104](../../../docs/ca-su-dung.md#uc-104) Chọn nơi đang làm
- [UC-105](../../../docs/ca-su-dung.md#uc-105) Quản lý cây đơn vị
- [UC-106](../../../docs/ca-su-dung.md#uc-106) Gắn cửa hàng vào tỉnh
- [UC-107](../../../docs/ca-su-dung.md#uc-107) Quản lý nhân viên
- [UC-108](../../../docs/ca-su-dung.md#uc-108) Phân công nhân viên
- [UC-109](../../../docs/ca-su-dung.md#uc-109) Quản lý vai trò và quyền
- [UC-110](../../../docs/ca-su-dung.md#uc-110) Đặt mã PIN duyệt (đã bỏ)
- [UC-111](../../../docs/ca-su-dung.md#uc-111) Cài đặt vận hành
- [UC-112](../../../docs/ca-su-dung.md#uc-112) Xem và sửa thông tin của mình
- [UC-113](../../../docs/ca-su-dung.md#uc-113) Chấm công

## Mã đang chạy thuộc mô-đun này

Đã dời hết vào đây ngày 25/12/2026 (thẻ NM-09), không đổi hành vi. Cơ sở dữ liệu vẫn lưu tên lớp cũ `App\Models\User`, `App\Models\OrgUnit`; `Relation::morphMap` ở `AppServiceProvider` trỏ sang lớp mới, đừng đổi hai khóa đó.

Ở lại `app/Providers` vì Laravel nạp nhà cung cấp dịch vụ từ đó:

- `Providers/AppServiceProvider.php`
- `Providers/Filament/AdminPanelProvider.php`: Laravel nạp nhà cung cấp dịch vụ từ `app/Providers`, ở lại.
- `Providers/FortifyServiceProvider.php`: lý do như trên.
