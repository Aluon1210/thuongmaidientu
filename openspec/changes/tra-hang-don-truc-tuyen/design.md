## Khảo sát

- `TraHang::donGoc` chỉ nhận `kenh = tai_quay`; phần còn lại (chia tiền, chống trả vượt, khóa, `nhapLai`, sự kiện `DonHoanThanh`) không phụ thuộc kênh.
- Đơn web chỉ chuyển cửa hàng khi `cho_xac_nhan` (WEB-04, WEB-12), nên `don_vi_id` lúc hoàn thành là cửa hàng đã giao.
- Đơn web có `khach_hang_id`, nên tra bằng số điện thoại và thu hồi điểm chạy sẵn. `DonHoanThanh` đã tạo hóa đơn gốc cho đơn web, nên HD-03 tự lập điều chỉnh.
- Đơn web không có `nguoi_ban_id` nên BC-08 không ghi hoa hồng cho đơn gốc và đơn trả.

## Quyết định

- **Đơn trả mang `kenh = tai_quay`** vì giao dịch diễn ra ở quầy: hiện trong "Đơn trong ca", không lẫn vào danh sách đơn trực tuyến. Nối về đơn web qua `don_goc_id`.
- **Tiền hoàn đơn web:** khoản `thu_ho` hoàn bằng `tien_mat`. Đơn đã chuyển khoản QR: thu ngân chọn. Mặc định `chuyen_khoan` chờ duyệt vì tiền nằm ở tài khoản công ty, không qua két, và có người thứ hai duyệt (QĐ-21); vẫn cho `tien_mat` vì QĐ-12 nói hoàn từ ca đang mở và khách có thể cần tiền ngay. Khoản chờ duyệt là dòng `thanh_toan` âm, `cho_thanh_toan`, gắn đơn trả và ca.
- **Không vượt số đã thu:** đơn web so số hoàn với tổng đã thu trừ mọi khoản đã hoàn hoặc đang chờ hoàn.
- Không đổi cấu trúc dữ liệu, không thêm quyền. Đơn trả chép tên và số điện thoại người nhận để trang "Cần hoàn tiền" gọi được khách.
- Số tài khoản khách không lưu riêng; thu ngân ghi vào lý do trả hoặc người duyệt gọi khách.

## Giao diện

Theo `thiet-ke-chuc-nang` (đọc tệp kỹ năng). Căn cứ là chính màn `doi-tra-hang` và trang "Đơn hàng đã mua" đang chạy; dùng lại thành phần sẵn có, chỉ thêm: dòng "Đặt trên trang web · đã trả …", hai nút chọn cách hoàn (chỉ đơn QR), nhãn "Đã trả một phần / Đã trả hàng" và số lượng đã trả ở trang khách. Ô chọn là nút radio có nhãn, bấm được bằng bàn phím, xuống dòng ở màn hẹp.

## Duyệt

Chủ cho làm không cần hỏi duyệt; phiên điều phối duyệt thay (việc được giao ngày 28/12/2026). Câu hỏi nhỏ chọn phương án đề xuất ở trên.
