## Context

Đơn chờ xác nhận chưa giữ tồn: tồn chỉ bị trừ khi cửa hàng xác nhận. `XuLyDonHang::huy` đã khóa dòng đơn, kiểm lại trạng thái, bỏ khoản thu hộ và ghi nhật ký.

## Decisions

- `khachHuy` đi qua cùng phần khóa và ghi với `huy`, chỉ khác điều kiện được làm: `nguoi_tao_id` của đơn là người đang hủy. Khóa dòng đơn nên chỉ một trong "khách hủy" và "cửa hàng xác nhận" đọc được trạng thái chờ xác nhận.
- Người chỉ thấy đơn nhờ trùng số điện thoại không hủy được: số trùng không đủ để thay đổi đơn.
- Lý do chọn từ danh sách `LY_DO_KHACH`, được để trống; giá trị ngoài danh sách bị bỏ. Đơn ghi "Khách tự hủy" hoặc "Khách tự hủy: …" để cửa hàng phân biệt.
- Hỏi lại bằng khung mở ra (`details`) có nút "Xác nhận hủy đơn", không cần JavaScript riêng.
- Hàm báo chuông chuyển từ `DatHang` sang `XuLyDonHang::baoCuaHang` để đơn mới và đơn khách hủy gửi đúng cùng một nhóm người. Lỗi thông báo không làm hỏng việc hủy.
- Công tắc nhận đơn (WEB-01) tắt vẫn hủy được đơn cũ.

## Risks / Trade-offs

- Khi có trả trước bằng QR (WEB-03), phải chặn tự hủy đơn đã trả tiền hoặc thêm bước hoàn tiền.
- Khách đặt rồi hủy nhiều lần sẽ làm cửa hàng nhận nhiều thông báo; chưa giới hạn.
