# Thiết kế

## Khảo sát

- Chênh lệch kiểm kê = số đếm − tồn hệ thống lúc đếm, duyệt thì cộng qua `GhiKho` (`app/Actions/KiemKe.php`). `GhiKho` đúng; lỗi là một lô hàng đi vào tồn bằng hai chứng từ.
- Chứng từ làm tăng tồn trễ so với hàng thật: phiếu nhập (`NhapHang`, cộng khi hoàn thành/duyệt) và phiếu chuyển đến (`ChuyenKho::nhan`). Cả hai cùng lỗi.
- Nơi gọi `ghiSoDem`, `congSoDem`, `gui`, `duyet`: `XemPhieuKiemKe` và trang phiếu chờ duyệt; đều đã hiện `ValidationException`, không cần đổi.
- `NhapHang` chưa có thao tác hủy, quy tắc phân quyền cấm xóa.

## Quyết định

1. Một hàm riêng trong `KiemKe` tra phiếu còn dở theo đơn vị và mặt hàng, gọi ở `luuDem` (chỉ mặt hàng được ghi số), `gui` và `duyet` (mọi dòng đã đếm), trong giao dịch, sau các lần khóa dòng.
2. Chặn cả khi đếm khớp: hàng thiếu có thể che đúng phần hàng mới về.
3. `NhapHang::huy` dùng quyền `Update:PhieuNhapHang` và khóa bản nháp sẵn có; nút ở trang xem phiếu.

4. Cột `bien_dong_cuoi_id`: id dòng sổ kho cuối của đơn vị và mặt hàng lúc đếm (0 nếu chưa có, trống nếu chưa đếm). `gui` và `duyet` từ chối khi có dòng sổ mới hơn mốc, số dương, khác `don_hang`. Chặn cả dòng đếm khớp, như quyết định 2.
5. Quét cộng dồn (`congSoDem`) giữ mốc cũ vì phần đã đếm không được đếm lại. Ghi số tổng mới (`ghiSoDem`) là đếm lại, lấy mốc mới.

Đã bỏ:

- Tính lại chênh lệch theo tồn lúc duyệt: hỏng luật bán trong lúc đếm, và vẫn cộng hai lần khi phiếu nhập hoàn thành sau kiểm kê.
- Chặn từ lúc lập phiếu kiểm kê, theo cả đơn vị: một phiếu nháp chờ hàng sẽ khóa toàn bộ việc đếm.
- So thời điểm đếm với `created_at` của sổ kho: chỉ chính xác tới giây.
- Không đổi cơ sở dữ liệu: dòng kiểm kê không lưu lúc đếm; mốc theo cả phiếu thì đếm mặt hàng khác sẽ đẩy mốc qua lô hàng vừa nhập.

## Cơ sở dữ liệu

Sửa tại chỗ tệp `2026_12_22_120100_tao_bang_kho.php`. Cơ sở dữ liệu `khoinghiep` đang dùng cần thêm cột trước khi chạy mã này:

```sql
ALTER TABLE chi_tiet_phieu_kiem_ke ADD bien_dong_cuoi_id BIGINT UNSIGNED NULL AFTER so_luong_he_thong_luc_dem;
```

Dòng cũ để trống nên không bị kiểm tra mốc. Quay lui: `DROP COLUMN bien_dong_cuoi_id`.

## Giới hạn

- Hàng đã nằm trên kệ, được đếm, rồi mới lập phiếu nhập sau khi kiểm kê đã duyệt: hệ thống không biết, vẫn cộng.
- Gõ một số tổng khác mà không đếm lại thật thì hệ thống tin số đó.

## Duyệt

Chủ cho làm luôn không hỏi; phiên điều phối duyệt thay khi gộp. Chưa có xác nhận tại thời điểm viết.
