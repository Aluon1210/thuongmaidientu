## Khảo sát và tái dùng

- `QuyTacDuyet::duocDuyet` (mọi phân công, không tự duyệt trừ chủ), cột `users.ma_pin` đã ẩn và không nằm trong nhật ký; `RateLimiter` như `XacMinhSoDienThoai`.

## Quyết định

- **Xác định người duyệt:** thu ngân chọn tên trong danh sách người duyệt được tại cửa hàng rồi người đó nhập PIN (PIN đã băm, không tra ngược ra người).
- **PIN:** 6 chữ số, không nhận sáu số giống nhau, `123456`, `654321`. Đặt hoặc đổi phải nhập lại mật khẩu.
- **Khóa:** sai 5 lần trong 15 phút thì khóa đến hết 15 phút đó, tính theo cặp thu ngân và người duyệt, nên bấm bừa không khóa quản lý ở máy khác. Nhập mật khẩu khi đặt PIN cũng giới hạn như vậy.
- **Bộ đếm** ở bộ nhớ đệm, đếm trước khi kiểm, trong khóa để yêu cầu song song không lọt. Nếu kho đệm mặc định là `database` thì dùng kho `file`, vì ghi cùng kết nối sẽ mất khi giao dịch bị hủy.
- Kiểm quyền trước, kiểm PIN sau: người không được duyệt thì không có phép thử PIN. "Sai PIN" và "chưa đặt PIN" báo như nhau.
- Nơi cần duyệt (QUAY-07, 08) gọi `MaPin::kiem` ở máy chủ và lấy cửa hàng, người lập từ máy chủ, không từ trình duyệt. Lưu người duyệt vào chứng từ là việc của thẻ đó.

## Phê duyệt

Chủ cho CON 2 tự làm ("TỰ ĐỘNG LÀM CHO TÔI"); CON TỔNG giao thẻ ngày 24/12/2026.
