## Khảo sát và tái dùng

- Bảng `ca_lam` chỉ có chỉ mục `(thu_ngan_id, dong_luc)`, không có ràng buộc "một ca đang mở".
- `XuLyDonHang::hoanThanh` đã đọc ca đang mở của người giao để ghi `thanh_toan.ca_lam_id`; nay có ca thật thì cột có số, cách tính không đổi.
- Người, đơn vị đã có ca thì khóa ngoại chặn xóa; trang quản trị đã đổi lỗi này thành thông báo "không xóa được".

## Quyết định

- `App\Actions\CaLamViec`: `mo`, `dong`, `dangMo`, `caDeBan`.
- Một ca đang mở cho một người trên mọi cửa hàng. Khi mở thì khóa dòng người dùng trong giao dịch rồi mới đọc ca: hai máy cùng bấm thì máy sau chờ và thấy ca của máy trước.
- Ca mở tại cửa hàng đang làm việc (người đó phải có phân công ở đó).
- Quyền: dùng tạm `XuLy:DonHang` (vai trò Thu ngân, Quản lý), không thêm quyền; QUAY-04 đổi sang quyền bán tại quầy ở một chỗ `CaLamViec::QUYEN`.
- Đóng ca chỉ của chính mình, đóng được cả khi đang làm ở nơi khác.
- Quên đóng ca hôm trước: ca vẫn mở và vẫn bán được; muốn mở ca mới phải đóng ca cũ. Chưa có đóng ca hộ. Chờ chủ quyết.
- `caDeBan` khóa dòng ca đến hết giao dịch bán, để đóng ca phải chờ đơn đang ghi.

## Phê duyệt

Chủ cho CON 2 tự làm ("TỰ ĐỘNG LÀM CHO TÔI"); CON TỔNG giao thẻ ngày 24/12/2026.
