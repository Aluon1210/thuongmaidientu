# Thiết kế

## Khảo sát

- Chênh lệch kiểm kê = số đếm − tồn hệ thống lúc đếm, duyệt thì cộng qua `GhiKho` (`app/Actions/KiemKe.php`). `GhiKho` đúng; lỗi là một lô hàng đi vào tồn bằng hai chứng từ.
- Chứng từ làm tăng tồn trễ so với hàng thật: phiếu nhập (`NhapHang`, cộng khi hoàn thành/duyệt) và phiếu chuyển đến (`ChuyenKho::nhan`). Cả hai cùng lỗi.
- Nơi gọi `ghiSoDem`, `congSoDem`, `gui`, `duyet`: `XemPhieuKiemKe` và trang phiếu chờ duyệt; đều đã hiện `ValidationException`, không cần đổi.
- `NhapHang` chưa có thao tác hủy, quy tắc phân quyền cấm xóa.

## Quyết định

1. Một hàm riêng trong `KiemKe` tra phiếu còn dở theo đơn vị và mặt hàng, gọi ở `luuDem` (chỉ mặt hàng được ghi số), `gui` và `duyet` (mọi dòng đã đếm), trong giao dịch, sau các lần khóa dòng.
2. Chặn cả khi đếm khớp: hàng thiếu có thể che đúng phần hàng mới về.
3. `NhapHang::huy` dùng quyền `Update:PhieuNhapHang` và khóa bản nháp sẵn có; nút ở trang xem phiếu.

Đã bỏ:

- Tính lại chênh lệch theo tồn lúc duyệt: hỏng luật bán trong lúc đếm, và vẫn cộng hai lần khi phiếu nhập hoàn thành sau kiểm kê.
- Chặn từ lúc lập phiếu kiểm kê, theo cả đơn vị: một phiếu nháp chờ hàng sẽ khóa toàn bộ việc đếm.
- Thêm cột thời điểm đếm để bắt phiếu lập và hoàn thành sau lúc đếm: phải đổi cơ sở dữ liệu, không phân biệt được hàng về trước hay sau khi đếm.

## Giới hạn

- Phiếu nhập lập và hoàn thành giữa lúc đếm và lúc gửi/duyệt, hoặc lập sau khi kiểm kê xong, hệ thống không biết hàng đã có trên kệ lúc đếm hay chưa.
- Bị chặn ở bước gửi/duyệt rồi hoàn thành phiếu nhập: số đếm cũ vẫn giữ tồn hệ thống cũ, và gõ lại đúng số đó không làm mới. Lỗi vì vậy yêu cầu xóa số đếm rồi đếm lại; hệ thống chưa ép được việc này ở `gui`, nhưng `luuDem` đã chặn mọi số ghi trong lúc phiếu còn dở.

## Duyệt

Chủ cho làm luôn không hỏi; phiên điều phối duyệt thay khi gộp. Chưa có xác nhận tại thời điểm viết.
