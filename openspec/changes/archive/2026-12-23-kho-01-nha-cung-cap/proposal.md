# Đề xuất

## Why

Đợt nhập hàng cần danh sách nhà cung cấp trước khi làm phiếu nhập (KHO-02). Bảng `nha_cung_cap` đã có nhưng chưa có mô hình, quyền hay màn hình.

## What Changes

- Thêm mô hình `NhaCungCap` và quy tắc phân quyền.
- Thêm màn hình "Nhà cung cấp" trong `/admin`, nhóm trình đơn "Kho": danh sách, thêm, sửa, tìm theo tên và số điện thoại, lọc theo trạng thái, tắt.
- Chặn xóa nhà cung cấp đã có phiếu nhập hoặc phiếu chi và báo lý do.

**Tác nhân:** người có quyền nhà cung cấp; thêm, sửa, xóa chỉ khi đang làm ở đơn vị gốc.

**Phạm vi:** không đổi cấu trúc dữ liệu; không làm phiếu nhập, công nợ, phiếu chi; không thêm quyền vào `RoleSeeder` (thuộc KHO-05).

**Tiêu chí nghiệm thu (theo thẻ):** thêm, sửa, tìm, tắt được; đã có chứng từ thì không xóa được và có lý do.
