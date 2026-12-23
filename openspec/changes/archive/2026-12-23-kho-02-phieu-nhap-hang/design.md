## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Dùng lại: `GhiKho` (ghi kho, giá vốn bình quân), bảng phiếu nhập có sẵn, `SanPham::THUE_SUAT`, `OrgUnit::queryVisibleTo`, cách viết quy tắc của `DonHangPolicy`, cách khóa của `XuLyDonHang`.

## Quyết định

- `NhapHang::luu` là chỗ ghi phiếu duy nhất; tiền và thuế không nhận từ trình duyệt.
- Thuế làm tròn theo từng nhóm thuế suất; `KCT`, `KKKNT` là 0.
- `NhapHang::hoanThanh` khóa phiếu rồi khóa dòng hàng trước khi gọi `GhiKho`, để MariaDB không báo lỗi 1020.
- Mỗi biến thể một dòng.
- Mô hình chặn sửa, xóa phiếu đã hoàn thành, vì chủ doanh nghiệp vượt qua quy tắc phân quyền.
- Quyền chưa gán cho vai trò mẫu (KHO-05).

## Dữ liệu

Sửa tệp `2026_12_22_120100_tao_bang_kho`: thêm `phieu_nhap_hang.tien_thue` và `chi_tiet_phieu_nhap_hang.thue_suat`. Cơ sở dữ liệu dùng chung `khoinghiep` đã chạy tệp này và hai bảng đang trống, nên thêm cột bằng tay, không dựng lại:

```sql
ALTER TABLE phieu_nhap_hang ADD COLUMN tien_thue BIGINT NOT NULL DEFAULT 0 AFTER tong_tien;
ALTER TABLE chi_tiet_phieu_nhap_hang ADD COLUMN thue_suat VARCHAR(10) NOT NULL DEFAULT '10' AFTER gia_nhap;
```

Cột có giá trị mặc định nên mã của nhánh khác không hỏng. Quay lui: `DROP COLUMN` hai cột đó.

## Rủi ro

Kế toán chưa xác nhận QĐ-03. Nếu giá vốn phải gồm thuế thì đổi cách tính; giá vốn của phiếu đã hoàn thành không tự sửa được.

## Phê duyệt

**Đã duyệt ngày 23/12/2026** trong phiên Con 2. Người yêu cầu trả lời "Sửa tệp, thêm cột: làm theo kế hoạch; sửa tệp tạo bảng, chạy ALTER thêm hai cột".
