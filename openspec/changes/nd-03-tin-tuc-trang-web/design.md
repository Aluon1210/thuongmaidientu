## Khảo sát và tái dùng

- Điều kiện hiện: `BaiViet::scopeDangHien` (thùng rác đã bị `SoftDeletes` loại); nội dung: `noiDungHien()`.
- Chuyên mục: `ChuyenMuc::baiViet()`, `ChuyenMuc::luaChon($boNhanh)` (ND-02, đang chờ vào `main`).

## Quyết định

- `App\Support\TinTuc`, chỉ đọc: `danhSach`, `theoChuyenMuc`, `chiTiet`, `moiNhat`. Cả bốn đi qua một truy vấn gốc: `dangHien()`, `loai = bai_viet`, mới nhất trước.
- **Trang chuyên mục cha gồm cả bài của chuyên mục con và cháu**: khách mở mục lớn thì mong thấy đủ tin; lấy nhánh bằng phần bù của `luaChon($id)`, không viết lại cách duyệt cây. Bài thuộc nhiều chuyên mục trong nhánh chỉ hiện một lần.
- Không lưu đệm, để bài hẹn giờ tự hiện đúng giờ. Thêm sau nếu đo thấy chậm.
- Danh sách không nạp `noi_dung` (tối đa 500 KB mỗi bài).

## Phê duyệt

Chủ cho CON 2 tự làm ("TỰ ĐỘNG LÀM CHO TÔI"); CON TỔNG giao thẻ ngày 24/12/2026.
