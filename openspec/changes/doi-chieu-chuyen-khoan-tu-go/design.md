# Thiết kế

## Context

- Đã có: `tien_ve.ma_giao_dich` và `thanh_toan.ma_giao_dich` đều không trùng ở cơ sở dữ liệu; `DoiChieuTienVe::nhan` bỏ khoảng trắng và viết hoa mã. Mã gõ ở quầy (`ThuTien::daNhanTien`) và ở trang "Tiền về chưa khớp" đều đi qua `nhan`. `GhiThanhToan::daHoan` (hoàn tiền) chỉ cắt khoảng trắng hai đầu và chỉ soát trùng trong `thanh_toan`.
- `XuLy:TienVe` đang cấp cho Kế toán và Quản lý; trang chưa khớp chỉ mở khi làm ở đơn vị gốc.
- Ngày 28/12/2026 cơ sở dữ liệu chung `khoinghiep`: `tien_ve` 0 dòng, `thanh_toan` 0 dòng có mã; không có mã trùng.
- Kỹ năng: `thiet-ke-chuc-nang`; theo mẫu trang bảng Filament sẵn có (`HoanTien`, `TienVeChuaKhop`), không cần kỹ năng tạo hình thêm.

## Decisions

- **Trùng mã**: không thêm ràng buộc mới, chỉ mục không trùng của `tien_ve` đã chặn hai đơn cùng lúc (khoản tiền mặt không có dòng `tien_ve`, `ma_giao_dich` để trống ở `thanh_toan`). `nhan` soát thêm `thanh_toan` (gồm mã hoàn tiền đã ghi, để không lỗi khi tạo đơn) và trả câu "Mã giao dịch này đã dùng cho đơn DH…" (chưa gắn đơn thì nêu số tiền và giờ ghi). Hai người ghi đúng cùng lúc thì người thua chỉ được báo mã vừa được ghi, bấm lại mới thấy đơn (đọc lại trong cùng giao dịch làm MariaDB báo lỗi 1020). Báo tự động lặp lại giữ nguyên cách xử lý cũ.
- **Cấu trúc dữ liệu**: sửa thẳng tệp tạo `tien_ve`, thêm `doi_chieu` (`khop`, `khong_thay`, trống là chờ), `doi_chieu_luc`, `nguoi_doi_chieu_id`, `ghi_chu_doi_chieu`, chỉ mục (`nguon`, `doi_chieu`). Quay lui bằng xóa bốn cột. Câu `ALTER` cho cơ sở dữ liệu chung ghi trong báo cáo triển khai.
- **Trang riêng** `doi-chieu-chuyen-khoan`, nhóm "Bán hàng": trang chưa khớp liệt kê tiền chưa có đơn và chỉ cho đơn vị gốc, còn đây là khoản đã có đơn và quản lý cửa hàng phải xem được. Không trùng dữ liệu, không nới quyền trang cũ.
- **Danh sách**: `nguon = bam_tay` và `don_hang_id` có giá trị, gồm cả đơn web do kế toán nhập tay. Cột: ngày nhận, cửa hàng (của đơn), người gõ, đơn, mã, số tiền, trạng thái kèm người, giờ, ghi chú. Bộ lọc trạng thái, mặc định "Chưa đối chiếu và không thấy tiền". Số trên menu là số khoản "Không thấy tiền" trong phạm vi. Xếp chồng trên điện thoại; danh sách rỗng ghi "Không có khoản nào cần đối chiếu".
- **Quyền**: xem = `XuLy:TienVe`, lọc đơn theo `OrgUnit::queryVisibleTo`; bấm = thêm điều kiện đang làm ở đơn vị gốc, kiểm lại ở máy chủ. Thu ngân không có quyền. Không thêm quyền mới nên không phải chạy lại dữ liệu mẫu.
- **Đổi trạng thái** trong `DoiChieuTienVe`, điều kiện nằm trong câu cập nhật: chờ → khớp hoặc không thấy; không thấy → khớp (tiền về muộn); khớp là cuối. Mỗi lần bấm ghi nhật ký hoạt động. Không chạm `so_tien`, `thanh_toan`, `don_hang`.
- **Ngân hàng báo lại**: trong nhánh báo lặp của `nhan`, cùng số tiền và khoản còn chưa khớp thì đặt `khop`, người để trống.
- **Hoàn tiền**: không sửa `daHoan`, không đưa khoản hoàn vào danh sách đối chiếu.

## Risks / Trade-offs

- Người có vai trò Quản lý phân công ở đơn vị gốc cũng bấm được (đã có quyền tương tự ở trang chưa khớp).
- Mã hoàn tiền cũng gõ tay nhưng `daHoan` không soát `tien_ve` và không bỏ khoảng trắng ở giữa: còn để ngỏ cho lần sau.
- Không gửi thông báo đẩy; quản lý và chủ thấy qua số trên menu.

## Phê duyệt

Chờ điều phối duyệt (chủ cho điều phối tự quyết ngày 28/12/2026).
