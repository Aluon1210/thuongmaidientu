## Why

Thủ kho chưa có cách nhập hàng từ nhà cung cấp. Tồn kho chỉ được đổi qua phiếu, và giá vốn phải tự tính từ giá nhập.

## What Changes

- Thêm thuế GTGT vào phiếu nhập: `thue_suat` trên từng dòng, `tien_thue` trên phiếu (QĐ-03: giá nhập chưa thuế).
- Thêm mô hình phiếu nhập và dòng hàng, quyền `…:PhieuNhapHang` kèm quy tắc theo đơn vị.
- Thêm `App\Actions\NhapHang`: lưu bản nháp (tính tiền ở máy chủ) và hoàn thành (ghi kho trong một giao dịch).

**Tác nhân:** người có quyền nhập hàng tại cửa hàng hoặc kho. **Tiêu chí nghiệm thu:** hoàn thành thì tăng tồn, ghi sổ kho, tính giá vốn bình quân; phiếu hoàn thành không sửa, không xóa được; không mở được phiếu của cửa hàng khác.

**Ngoài phạm vi:** biểu mẫu, duyệt vượt hạn mức (KHO-03), công nợ (KHO-04), gán quyền cho vai trò mẫu (KHO-05), xóa hoặc hủy phiếu, sửa tay tiền thuế.

## Năng lực mới

- `phieu-nhap-hang`

## Ảnh hưởng

Tệp tạo bảng kho, `app/Actions/`, `app/Models/`, `app/Policies/`, `tests/`, tài liệu. Không thêm thư viện.
