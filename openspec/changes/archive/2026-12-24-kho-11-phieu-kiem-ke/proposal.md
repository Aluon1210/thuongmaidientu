# Đề xuất: KHO-11 Phiếu kiểm kê (máy chủ)

## Why

Số trên máy lệch với hàng trên kệ mà chưa có cách đếm và điều chỉnh có người duyệt.

## What Changes

- Phiếu kiểm kê chụp số hệ thống lúc bắt đầu đếm (mục 1 của thẻ).
- Ghi số đếm, gửi duyệt, duyệt, từ chối, hủy; khi duyệt cộng phần chênh lệch qua `GhiKho` (mục 4).
- Kiểm thử bán hàng khi phiếu đang chờ duyệt và đang đếm (mục 5).
- Quyền mới `ViewAny:`, `View:`, `Create:`, `Update:PhieuKiemKe`.

Không làm: màn hình đếm bằng máy quét và danh sách lệch (mục 2, 3, CON 1), nhắc kiểm kê (KHO-12).

## Capabilities

### New Capabilities

- `kiem-ke`: phiếu kiểm kê từ lúc đếm đến lúc chênh lệch vào tồn.

### Modified Capabilities

Không có.

## Impact

`app/Actions/KiemKe.php`, mô hình và quy tắc phân quyền của phiếu kiểm kê, `RoleSeeder`, `filament-shield.php`. **Đổi cấu trúc** `phieu_kiem_ke` và `chi_tiet_phieu_kiem_ke` (sửa thẳng tệp tạo bảng). `NhapTonDauKy` không đổi mã.
