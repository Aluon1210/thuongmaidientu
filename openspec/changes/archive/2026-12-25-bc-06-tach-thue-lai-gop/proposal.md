## Why

Lãi gộp ở bảng tổng quan hiện lấy doanh thu (đã gồm thuế) trừ giá vốn (chưa thuế), nên luôn cao hơn lãi thật. Cần cùng cơ sở chưa thuế ở cả hai vế.

## What Changes

- Thêm một hàm trong `BaoCaoBanHang` tính doanh thu chưa thuế theo từng dòng hàng, dựa vào `thue_suat` lưu ở `chi_tiet_don_hang` lúc bán (mã `KCT`, `KKKNT` tính 0%). Giảm giá và tiền trừ điểm của đơn chia theo tỷ lệ tiền hàng từng dòng trước khi tách thuế.
- `SoLieuTongQuan` dùng doanh thu chưa thuế này để tính "Lãi gộp"; ô "Doanh thu" không đổi, vẫn gồm thuế.
- Bỏ câu "chưa tách thuế GTGT" ở mô tả ô và ở `docs/nghiep-vu.md`.

**Tác nhân:** chủ, quản lý, kế toán (người xem được ô "Lãi gộp"). **Tiêu chí nghiệm thu:** bán 1.100.000đ thuế 10%, giá vốn 700.000đ thì lãi gộp 300.000đ; đơn trả làm giảm đúng phần của nó.

**Ngoài phạm vi:** đổi ô "Doanh thu", báo cáo thuế, đổi cách tính ở `XepHangCuaHang` hay `DoanhThuTheoChuoi`.

## Năng lực bị đổi

- `bang-tong-quan`

## Ảnh hưởng

`BaoCaoBanHang`, `SoLieuTongQuan`, `docs/nghiep-vu.md`, `tests/Feature/TongQuanTest.php` (cần sửa để kiểm chứng công thức mới và các giá trị "Lãi gộp" mong đợi cũ không còn đúng — ngoài danh sách "Được sửa" gốc của thẻ nhưng cần thiết để có bằng chứng kiểm thử, ghi rõ trong báo cáo). Không đổi cơ sở dữ liệu, không gọi mô-đun khác.
