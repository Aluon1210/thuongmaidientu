# Thiết kế

## Cấu trúc dữ liệu

Sửa thẳng `2026_12_22_120100_tao_bang_kho.php` (chưa có máy chủ thật, `co-so-du-lieu.md` mục 3):

| Bảng | Cột | Vì sao |
|---|---|---|
| `phieu_kiem_ke` | `loai` (mặc định `ton_dau_ky`) | Tách phiếu tồn đầu kỳ khỏi phiếu kiểm kê trên danh sách. Mặc định này để `NhapTonDauKy` và dòng cũ đúng mà không sửa mã, không bổ sung dữ liệu cũ; `KiemKe` luôn ghi `kiem_ke`. |
| `phieu_kiem_ke` | `nguoi_sua_id`, `ly_do_tu_choi` | Người ghi số đếm cuối không tự duyệt; lý do từ chối. |
| `chi_tiet_phieu_kiem_ke` | `so_luong_dem` cho phép trống | Trống là chưa đếm, khác 0. |
| `chi_tiet_phieu_kiem_ke` | `so_luong_he_thong_luc_dem` | Số hệ thống lúc đếm dòng đó. |

Cơ sở dữ liệu `khoinghiep` đã chạy tệp cũ, sửa tay một lần (chỉ thêm, không mất dữ liệu):

```sql
ALTER TABLE phieu_kiem_ke
  ADD loai varchar(20) NOT NULL DEFAULT 'ton_dau_ky' AFTER don_vi_id,
  ADD nguoi_sua_id bigint unsigned NULL AFTER nguoi_tao_id,
  ADD ly_do_tu_choi varchar(255) NULL AFTER duyet_luc,
  ADD CONSTRAINT phieu_kiem_ke_nguoi_sua_id_foreign FOREIGN KEY (nguoi_sua_id) REFERENCES users (id);
ALTER TABLE chi_tiet_phieu_kiem_ke
  MODIFY so_luong_dem int NULL,
  ADD so_luong_he_thong_luc_dem int NULL;
```

## Vòng đời

`ban_nhap` (đang đếm) → `cho_duyet` → `hoan_thanh`; từ chối về `ban_nhap`; bản nháp hủy được (`da_huy`). Gửi mà không dòng nào lệch thì hoàn thành luôn: không có gì vào tồn nên không cần duyệt. Chưa đếm dòng nào thì không gửi được.

Mỗi đơn vị chỉ một phiếu đang mở (nháp hoặc chờ duyệt): hai phiếu cùng đếm một kệ sẽ cộng chênh lệch hai lần. Khóa dòng đơn vị khi tạo để hai người bấm cùng lúc chỉ một phiếu.

## Bán hàng trong lúc đang đếm

Bắt đầu đếm chép `so_luong_he_thong` cho mọi dòng tồn (mục 1). Khi ghi số đếm của một dòng, máy chủ chép thêm số hệ thống đúng lúc đó. **Chênh lệch = số đếm − số hệ thống lúc đếm.** Chụp 10, bán 1, đếm 9: số lúc đếm là 9, lệch 0. Đếm 10 rồi mới bán: lệch vẫn 0.

Không chọn cách cộng sổ kho từ lúc chụp đến lúc đếm: cần thêm mốc thời gian, kết quả như nhau vì tồn chỉ đổi qua `GhiKho`.

Dòng gửi lại với số không đổi thì giữ số lúc đếm cũ, để một màn hình lưu cả phiếu không làm lệch oan sau khi có đơn bán. Muốn đếm lại ra đúng số cũ thì xóa (gửi trống) rồi ghi lại. Từ chối thì xóa số đếm của các dòng lệch để đếm lại.

Giới hạn: hàng bán **giữa hai lần quét của cùng một mặt hàng**, lấy đúng cái đã quét, vẫn làm lệch 1; người duyệt từ chối để đếm lại. Hàng đã về kệ và đã đếm nhưng phiếu nhập hoàn thành sau lúc đếm thì bị cộng hai lần: hoàn thành phiếu nhập trước khi đếm.

## Duyệt

Qua `QuyTacDuyet::duyetPhieu` (quyền `Duyet:ChungTu` đúng phạm vi, người lập không tự duyệt trừ chủ, chỉ một lần). Thêm người ghi số đếm cuối cũng không tự duyệt, như người sửa cuối của phiếu nhập: người nhập số là người có thể bịa chênh lệch.

Trong giao dịch: khóa dòng phiếu, khóa tồn, rồi `GhiKho::ghi` phần chênh lệch (`loai_chung_tu = phieu_kiem_ke`). Không ghi đè bằng số đếm. Tồn không đủ để trừ thì báo tên mặt hàng và số còn, không ghi gì, phiếu vẫn chờ duyệt.

## Giá vốn hàng thừa

1. Đơn vị đã có sổ kho của mặt hàng: giá vốn bình quân hiện tại của đơn vị (kể cả 0 của hàng tặng).
2. Chưa có: giá vốn bình quân khác 0 của dòng tồn cập nhật gần nhất trong toàn doanh nghiệp.
3. Không nơi nào có: từ chối ngay lúc gửi, kèm tên mặt hàng; nhập bằng phiếu nhập hoặc tồn đầu kỳ (có giá vốn) rồi đếm lại. Không lấy 0 vì làm lãi gộp ảo.

## Quyền

`ViewAny:`, `View:`, `Create:`, `Update:PhieuKiemKe`, khai ở `custom_permissions` (chưa có tài nguyên Filament). Thủ kho và Quản lý đủ bốn; Kế toán chỉ xem; duyệt dùng `Duyet:ChungTu` có sẵn.

## Quay lui

Gỡ mã; các cột thêm để lại không ảnh hưởng.
