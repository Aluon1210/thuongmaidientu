## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản.

- `chi_tiet_don_hang` chụp `don_gia` (đã gồm thuế), `gia_von` (chưa thuế), `thue_suat` lúc bán. `don_hang` có `tien_hang` (tổng tiền hàng trước giảm giá, trừ điểm), `tien_giam_gia`, `tien_tru_diem`, `tong_tien`.
- `SoLieuTongQuan::oDoanhThu()` hiện: `doanhThu = sum(tong_tien)`, `giaVon = sum(so_luong*gia_von)`, `Lãi gộp = doanhThu - giaVon`.
- Đơn trả hàng là đơn âm (`don_goc_id` trỏ về đơn gốc): mọi số liệu âm, nên công thức theo tỷ lệ áp dụng y hệt cho đơn trả, không cần nhánh riêng.

## Quyết định

- **Công thức từng dòng:** `dòng_trước_giảm = don_gia * so_luong`; `tỷ_lệ = dòng_trước_giảm / tien_hang` (đơn `tien_hang = 0` thì dòng đó không đóng góp, tránh chia cho 0); `dòng_sau_giảm = dòng_trước_giảm - (tien_giam_gia + tien_tru_diem) * tỷ_lệ`; `dòng_trước_thuế = dòng_sau_giảm / (1 + thuế_suất/100)`, `KCT`/`KKKNT` thuế suất 0. Cộng dồn ở cơ sở dữ liệu (một câu `selectRaw`), không kéo từng dòng ra tính ở PHP, để còn nhanh ở quy mô lớn.
- **Ép kiểu chuỗi thuế suất sang số:** dùng `(thue_suat + 0)` thay vì `CAST`, vì chạy được cả trên SQLite (kiểm thử) và MariaDB (thật).
- **Vị trí hàm:** `BaoCaoBanHang::doanhThuTruocThue(Builder $donHoanThanh): int`, nhận `Builder` đã lọc kỳ và phạm vi (giống `donHoanThanh()`), tự `join` và tính bên trong, trả số nguyên (làm tròn).
- **Không đổi:** ô "Doanh thu" (vẫn `sum(tong_tien)`, trùng xếp hạng cửa hàng), `XepHangCuaHang`, `DoanhThuTheoChuoi`.

## Kiểm thử

Thẻ chỉ ghi "Được sửa: BaoCaoBanHang, SoLieuTongQuan, nghiep-vu.md", không nêu tệp kiểm thử. Đây là thay đổi cách tính tiền nên tôi vẫn sửa `tests/Feature/TongQuanTest.php`: bộ dữ liệu `don()` dùng sẵn gán `don_gia` cố định không khớp `tien_hang` (chỉ để kiểm tra số lượng, giá vốn), nên các "Lãi gộp" mong đợi cũ không còn đúng với công thức mới và phải viết lại cho khớp (giữ nguyên ý định: theo kỳ, giờ Việt Nam, trừ hàng trả), cộng thêm kịch bản đúng ví dụ nghiệm thu của thẻ (1.100.000đ, thuế 10%, giá vốn 700.000đ) và một kịch bản giảm giá, trừ điểm, nhiều thuế suất.

## Phê duyệt

CON TỔNG giao thẻ 25/12/2026 (tin nhắn giữa các phiên), chủ đã cho làm các thẻ Trello không cần hỏi từng thẻ ("thực hiện code các module theo kiến trúc OpenSpec được Trello phân công", 25/12/2026). Không có quyết định nghiệp vụ nào chưa chốt phát sinh khi làm.

## Kết quả kiểm chứng

Xem `tasks.md` và báo cáo cuối của phiên.
