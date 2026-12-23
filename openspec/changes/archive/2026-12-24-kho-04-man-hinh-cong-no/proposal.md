# Đề xuất: màn hình công nợ và phiếu chi (KHO-04)

## Why

Phần máy chủ đã tính được công nợ và ghi được phiếu chi, nhưng chưa có màn hình nào dùng.

## What Changes

- Danh sách nhà cung cấp thêm cột "Còn nợ" và nút "Công nợ".
- Trang công nợ từng nhà cung cấp: đã nhập, đã trả, còn nợ, lịch sử phiếu nhập và phiếu chi.
- Nút "Ghi phiếu chi", ghi rõ không lấy tiền từ két. Chủ xóa được phiếu chi ghi nhầm.

## Impact

`app/Filament/Resources/NhaCungCap/`, `CongNoManHinhTest`. Không đổi cơ sở dữ liệu, không đổi phần ghi nghiệp vụ, không thêm tên quyền. Quyền cho vai trò mẫu thuộc KHO-05.
