## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Dùng lại: `QuyTacDuyet` (NM-07), `NhapHang` (KHO-02), `BusinessSettings::purchase_approval_amount`, cột `nguoi_duyet_id`, `duyet_luc` có sẵn.

## Quyết định

- Đọc hạn mức trước giao dịch; so với `tong_tien` của dòng phiếu đã khóa. Lớn hơn mới phải duyệt.
- Người đủ quyền duyệt bấm hoàn thành phiếu vượt hạn mức vẫn ra chờ duyệt, rồi bấm duyệt: một đường duy nhất.
- `NhapHang::duyet` và `tuChoi` gọi `QuyTacDuyet::duyetPhieu`; phần ghi thêm chạy trong cùng giao dịch.
- Người sửa cuối (`nguoi_sua_id`) bị chặn tự duyệt ở `NhapHang`, không sửa `QuyTacDuyet`; kiểm lại trên dòng đã khóa.
- Từ chối đưa phiếu về bản nháp, lưu `ly_do_tu_choi`, người và giờ từ chối ở `nguoi_duyet_id`, `duyet_luc`. Gửi lại thì xóa ba giá trị này.

## Dữ liệu

Sửa tệp `2026_12_22_120100_tao_bang_kho`. Cơ sở dữ liệu dùng chung `khoinghiep` đã chạy tệp này nên thêm cột bằng tay:

```sql
ALTER TABLE phieu_nhap_hang
  ADD COLUMN nguoi_sua_id BIGINT UNSIGNED NULL AFTER nguoi_tao_id,
  ADD COLUMN ly_do_tu_choi VARCHAR(255) NULL AFTER duyet_luc,
  ADD CONSTRAINT phieu_nhap_hang_nguoi_sua_id_foreign FOREIGN KEY (nguoi_sua_id) REFERENCES users (id);
```

Hai cột cho phép trống nên mã của nhánh khác không hỏng. Quay lui: bỏ khóa ngoại rồi `DROP COLUMN` hai cột.

## Rủi ro

Chia một đơn lớn thành nhiều phiếu dưới hạn mức thì không phải duyệt; thẻ không yêu cầu chặn. Chỉ chặn người lập và người sửa cuối: người sửa giá rồi để người khác sửa tiếp thì vẫn duyệt được.

## Phê duyệt

**Đã duyệt ngày 23/12/2026** trong phiên Con 2. Người yêu cầu trả lời "Làm theo đề xuất: tổng gồm thuế, từ chối về bản nháp, thêm hai cột bằng ALTER".
