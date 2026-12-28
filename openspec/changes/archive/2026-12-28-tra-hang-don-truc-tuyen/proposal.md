## Why

Phần mềm chỉ trả được hàng cho đơn bán tại quầy; đơn đặt trên trang web không trả được, nên trang chính sách đổi trả phải để trống đoạn này (ND-04 phát hiện, ghi ở `docs/dieu-phoi.md`).

## What Changes

- Tác nhân: thu ngân đang mở ca (trả hàng), người đối chiếu tiền (chuyển lại tiền), khách (xem đơn đã trả).
- Màn `/admin/doi-tra-hang` nhận thêm đơn đặt trên trang web đã giao xong, tra bằng mã đơn hoặc số điện thoại. Dùng lại `TraHang` (QUAY-10) theo QĐ-12: 7 ngày tính từ lúc giao xong, trả tại cửa hàng đã giao.
- Đơn trả khi nhận: hoàn tiền mặt từ ca. Đơn đã trả bằng QR: thu ngân chọn "chuyển khoản lại" (mặc định, vào "Cần hoàn tiền" chờ người duyệt, QĐ-21) hoặc "tiền mặt tại cửa hàng". Cả hai đều phải có người duyệt mới đưa tiền (chủ chốt 28/12/2026): tiền mặt chờ quản lý duyệt ở trang "Hoàn tiền mặt", duyệt xong thu ngân mới bấm "Đã đưa tiền mặt cho khách" và lúc đó mới ghi két.
- Tồn, điểm (KH-05), hóa đơn điều chỉnh (HD-03), sổ quỹ (QUAY-17) đi như trả đơn quầy. Đơn web không có người bán nên không có hoa hồng để trừ.
- Trang tài khoản của khách hiện đơn đã trả một phần hoặc toàn bộ.
- Viết lại đoạn đổi trả trong lệnh `noi-dung:tao-trang-chinh-sach`.

Ngoài phạm vi: khách tự gửi yêu cầu trả trên web, trả qua người giao, đổi cửa hàng nhận trả, sửa bài đã tạo trong cơ sở dữ liệu.

Nghiệm thu: các kịch bản trong đặc tả có kiểm thử đạt; đi lại được trên màn hình 375px.
