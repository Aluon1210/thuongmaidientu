## Khảo sát

- `MaPin::kiem` và `MaPin::nguoiDuyet` chưa nơi nào gọi. `MaPin::duocDat`, `dat` chỉ trang Hồ sơ dùng.
- `QuyTacDuyet` vẫn cần cho ba việc kho (nhập hàng, chuyển kho, kiểm kê), giữ nguyên.
- Mục "Hồ sơ của tôi" ở menu trang quản trị giữ lại, vì vẫn là lối vào trang Hồ sơ.

## Quyết định

- **Giữ cột `users.ma_pin`** và vẫn ẩn nó khỏi dữ liệu trả ra. Muốn bỏ cột phải sửa tệp tạo bảng đã chạy trên cơ sở dữ liệu dùng chung, nên để lần dựng lại sau. Cột cho phép trống, không ai đọc hay ghi.
- `don_hang.nguoi_duyet_giam_gia_id`, `don_hang.nguoi_duyet_huy_id` để trống, cũng bỏ ở lần dựng lại.
- `don_hang` **chưa có cột lý do giảm giá** (chỉ có `ly_do_huy`). QUAY-07 cần thêm.

## Đánh đổi đã nói với chủ

Thu ngân có thể hủy đơn để lấy tiền mặt, và việc đó chỉ phát hiện được sau, qua chuông và lý do.

## Phê duyệt

Chủ nhắn trực tiếp ở phiên CON 2 ngày 25/12/2026: "tôi nghĩ là bỏ đi mã pin , thêm rắc rối và ảnh hưởng quá trình làm việc". Khi được hỏi cách thay, chủ chọn "Làm luôn, báo quản lý" thay vì "Chỉ quản lý làm được" hoặc "Quản lý duyệt từ xa". Quyết định này thay phần mã PIN của QĐ-11; phần "chỉ khi ca còn mở, ca đã đóng thì dùng trả hàng" giữ nguyên.
