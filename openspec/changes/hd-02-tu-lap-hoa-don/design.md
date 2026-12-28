## Khảo sát

- Điểm phát `DonHoanThanh`: `BanTaiQuay`, `TraHang` (đơn trả, có `don_goc_id`), `XuLyDonHang::hoanThanh`. Sự kiện phát trong giao dịch.
- Dùng lại: `DuongTruyenHoaDon` (HD-01), mẫu trang `TienVeChuaKhop`, mẫu in `filament.hoa-don`, `OrgUnit::queryVisibleTo`.
- Giao diện: theo mẫu có sẵn của hộp thu tiền và trang danh sách; không cần thiết kế mới.

## Quyết định

- Lớp nghe tạo dòng `cho_gui` ngay trong giao dịch (không trùng `don_hang_id`), đẩy việc vào hàng đợi bằng `DB::afterCommit` bọc `rescue`: hàng đợi hỏng cũng không báo lỗi cho thu ngân.
- Đơn trả (`don_goc_id` khác trống) không lập hóa đơn mới, để HD-03.
- Đơn hủy sau khi bán vẫn gửi hóa đơn gốc, để HD-03 có hóa đơn mà điều chỉnh; không tự chọn cách điều chỉnh.
- Gửi: khóa bộ đệm theo hóa đơn, đọc lại trạng thái, gọi `tra()` trước `gui()`. Mọi ngoại lệ ghi vào cột `loi`.
- Người mua: kiểm tra và ghi trong giao dịch bán qua `LapHoaDon::ghiNguoiMua`, trước khi phát sự kiện. Bỏ trống tên thì gửi `ten_nguoi_nhan` của đơn trực tuyến, không có thì "Khách lẻ".
- Trạng thái: `cho_gui`, `da_gui`, `loi`. Lỗi mạng và bị từ chối cùng là `loi`, phân biệt bằng nội dung lỗi.
- Quyền `XuLy:HoaDon` cho Kế toán (Quản lý nhận theo); danh sách giới hạn theo đơn vị người xem thấy được, kiểm ở máy chủ.
- Sửa người mua (`LapHoaDon::suaNguoiMua`): chỉ trạng thái `loi`, dùng chung khóa với lúc gửi, hỏi `tra()` trước để không sửa hóa đơn đã phát hành mà mất câu trả lời; không hỏi được thì từ chối. Nhật ký dùng `activity_log` có sẵn (sự kiện `sua_nguoi_mua`), không thêm cột. Lưu xong đặt `cho_gui` và đẩy `GuiHoaDon`.
- Lịch `hoa-don:gui-sot` chạy 23:00 giờ Việt Nam.

## Dữ liệu, phục hồi

Một tệp thay đổi cơ sở dữ liệu mới, không sửa bảng cũ, không bổ sung dữ liệu cũ. Quay lui: xóa bảng. Cơ sở dữ liệu đang chạy cần `migrate` và chạy lại `RoleSeeder`.

## Phê duyệt

Phiên điều phối duyệt thay theo lời chủ ngày 28/12/2026.
