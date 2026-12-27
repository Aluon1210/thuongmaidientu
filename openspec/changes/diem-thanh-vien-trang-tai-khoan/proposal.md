# Điểm và hạng thành viên trong tài khoản

## Why

Khách không thấy điểm trên trang Thông tin của tôi dù đã có cấu trúc dữ liệu khách hàng thân thiết. Khảo sát cơ sở dữ liệu hiện tại cho thấy bảng `lich_su_diem` rỗng và tài khoản được phản ánh chưa liên kết với khách hàng. Thành phần cột tài khoản chỉ hiện điểm khi có ít nhất một dòng sổ điểm. Cách ẩn này khiến người dùng không biết cần xác minh số hoặc chưa có lịch sử.

## What Changes

- Luôn có mục Thành viên và điểm trong khu vực tài khoản.
- Hiển thị thẻ thành viên, điểm hiện có, chi tiêu xét hạng trong 12 tháng, hạng và tiến độ tới hạng kế tiếp.
- Có lịch sử cộng, trừ điểm với bộ lọc và phân trang.
- Khi chưa xác minh số, hiển thị trạng thái cần xác minh và dẫn tới biểu mẫu hiện có.
- Giữ màu cam đất, kiểu chữ và thành phần của trang hiện tại. Tham khảo cách chia thông tin của CellphoneS và Quà Tặng VIP.
- Phạm vi đề xuất này là tra cứu dữ liệu. Luồng tự cộng điểm khi hoàn thành đơn và dùng điểm khi thanh toán chưa được triển khai trong mã đã khảo sát. Hai luồng này cần thiết kế riêng, gồm xử lý gọi lặp và trả hàng, trước khi hứa quyền lợi cho khách.

## Năng lực

Bổ sung `diem-thanh-vien`, dùng lại quy tắc sổ điểm và hạng tại đặc tả `khach-hang-than-thiet`. Không đổi cách đăng ký, phân quyền quản trị hoặc xác minh số điện thoại.

## Ảnh hưởng

Tác động cột tài khoản dùng chung, trang tài khoản và đơn đã mua, thêm trang thành viên và phần truy vấn dùng chung. Không đổi bảng, không tạo điểm mẫu cho tài khoản thật. Nghiệm thu bằng trạng thái chưa xác minh, chưa có điểm, có điểm, chi tiêu qua mốc hạng và cố xem dữ liệu người khác.
