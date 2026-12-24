# Đề xuất: KHO-06 phiếu chuyển kho (máy chủ)

## Why

Kho chuỗi chưa có cách chia hàng về cửa hàng mà tồn và giá vốn hai nơi vẫn đúng.

## What Changes

- Phiếu chuyển kho: lập, gửi, duyệt (đồng thời xuất), nhận, từ chối, hủy.
- Xuất thì trừ nơi gửi và chép giá vốn; nhận thì cộng nơi nhận theo giá vốn đó.
- Quyền mới `ViewAny:`, `View:`, `Create:`, `Update:PhieuChuyenKho`.

Không làm: biểu mẫu (mục 2, CON 1), danh sách chờ duyệt (KHO-07).

## Capabilities

### New Capabilities

- `chuyen-kho`: hàng đi từ nơi này sang nơi khác qua phiếu có duyệt và xác nhận nhận.

### Modified Capabilities

Không có.

## Impact

`app/Actions/ChuyenKho.php`, mô hình và quy tắc phân quyền, `RoleSeeder`, `filament-shield.php`. Không đổi cấu trúc dữ liệu (bảng đã có).
