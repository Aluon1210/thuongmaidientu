## Vì sao

Thẻ KHO-04: chủ doanh nghiệp cần biết còn nợ từng nhà cung cấp bao nhiêu và ghi lại lần trả tiền.

## Thay đổi

- Công nợ tính từ chứng từ: tổng phiếu nhập hoàn thành trừ tổng phiếu chi, không lưu số dư.
- `App\Actions\ChiNhaCungCap` là chỗ ghi phiếu chi duy nhất.
- Mô hình và quy tắc phân quyền cho phiếu chi.

Không làm: màn hình (con 1), gán quyền cho Kế toán (KHO-05), chi theo từng phiếu nhập, hạn thanh toán, nợ đầu kỳ.

## Năng lực

### Mới

- `cong-no-nha-cung-cap`: tính công nợ và ghi phiếu chi.

### Sửa

Không có.

## Ảnh hưởng

Mô hình `NhaCungCap`, lớp mới cho phiếu chi, tài liệu. Không đổi cấu trúc dữ liệu.
