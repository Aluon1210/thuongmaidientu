# Thiết kế

## Khảo sát

- `App\Actions\NhapTonDauKy::handle` đã ghi phiếu kiểm kê, tồn, sổ kho trong một giao dịch, khóa tồn rồi mới kiểm sổ kho: dùng nguyên. Lớp này không tự kiểm quyền.
- `NhapTuTep` có phần đọc `.xlsx` (ô số, công thức, dòng trống giữ số dòng): tách sang `Nen\Support\DocTepXlsx` để `Kho` dùng chung.
- Giao diện mẫu: trang `NhapSanPhamTuTep`. Đã dùng theo mẫu này thay cho kỹ năng thiết kế riêng: cùng luồng tải mẫu, tải lên, xem trước, ghi. Khác: bảng gộp cột để đọc được ở khổ 375px, có hỏi lại trước khi ghi.

## Quyết định

1. Quyền: `QuyTacDuyet::duocDuyet` cho đơn vị nhận, danh sách chọn lọc bằng `locDuyetDuoc`. Trang chỉ mở khi người dùng có ít nhất một nơi nhập được. Không thêm quyền mới, không phụ thuộc đơn vị đang chọn.
2. `NhapTonTuTep::doc` chỉ đọc; `ghi` kiểm quyền, đọc lại tệp, còn lỗi thì dừng, hết lỗi thì gọi `NhapTonDauKy` một lần (một giao dịch, tự thử lại khi khóa chéo). Không bọc thêm giao dịch.
3. "Chưa có tồn, chưa có biến động": đơn vị không có dòng `bien_dong_kho` nào của biến thể và `ton_kho.so_luong` không khác 0. Dòng tồn 0 do chọn hàng không chặn.
4. Một cột mã nhận cả mã hàng và mã vạch; khớp hai biến thể khác nhau thì báo lỗi.
5. Số lượng phải lớn hơn 0 (dòng không nhập thì xóa khỏi tệp); giá vốn bắt buộc, được bằng 0.

## Giới hạn

- Tối đa 2000 dòng một tệp, 5 MB.
- Ghi rồi chưa sửa được trên màn hình; sai số lượng thì kiểm kê.

## Duyệt

Chủ cho làm luôn không hỏi; phiên điều phối duyệt thay khi gộp. Chưa có xác nhận tại thời điểm viết.
