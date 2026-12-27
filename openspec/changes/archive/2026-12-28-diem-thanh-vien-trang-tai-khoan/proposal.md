# Điểm và hạng thành viên trong tài khoản

## Why

Khách không thấy điểm và hạng trong tài khoản. Điểm (KH-02, KH-03, KH-05) và hạng (KH-04, phần quầy và quản trị) đã chạy, nhưng cột tài khoản chỉ hiện điểm khi sổ có ít nhất một dòng, và trang khách chưa hiện hạng. Cách ẩn này khiến người dùng không biết cần xác minh số hoặc chưa có lịch sử.

## What Changes

- Luôn có mục Thành viên và điểm trong khu vực tài khoản.
- Hiển thị thẻ thành viên, điểm hiện có, chi tiêu xét hạng trong 12 tháng, hạng và tiến độ tới hạng kế tiếp.
- Có lịch sử cộng, trừ điểm với bộ lọc và phân trang.
- Khi chưa xác minh số, hiển thị trạng thái cần xác minh và dẫn tới biểu mẫu hiện có.
- Giữ màu cam đất, kiểu chữ và thành phần của trang hiện tại. Tham khảo cách chia thông tin của CellphoneS và Quà Tặng VIP.
- Phạm vi là tra cứu dữ liệu. Cộng điểm, đổi điểm tại quầy, thu hồi điểm đã có theo đặc tả `khach-hang-than-thiet` và không đổi.

## Năng lực

Bổ sung `diem-thanh-vien`, dùng lại quy tắc sổ điểm và hạng tại đặc tả `khach-hang-than-thiet`. Không đổi cách đăng ký, phân quyền quản trị hoặc xác minh số điện thoại.

## Ảnh hưởng

Tác động cột tài khoản dùng chung, trang tài khoản và đơn đã mua, thêm trang thành viên và phần truy vấn dùng chung. Không đổi bảng, không tạo điểm mẫu cho tài khoản thật. Nghiệm thu bằng trạng thái chưa xác minh, chưa có điểm, có điểm, chi tiêu qua mốc hạng và cố xem dữ liệu người khác.
