## Context

Hợp đồng ở `docs/api-contract.md`, mục KH-01. Người dùng: quản lý và chủ, trên máy tính hoặc điện thoại, khi khách hỏi về lần mua trước.

## Decisions

- Tài nguyên Filament theo mẫu "Đơn trực tuyến": danh sách, xem, sửa. Không tạo, không xóa hàng loạt.
- Phạm vi nằm ở `getEloquentQuery()`, nên mở thẳng khách ngoài phạm vi ra 404. Không bật tìm kiếm chung.
- Từ khóa tìm không lên địa chỉ trang: khai lại `tableSearch` không có `#[Url]`.
- Lịch sử mua dùng giao diện riêng, chung phần nhãn bảo hành với "Tra cứu hóa đơn". Đơn ngoài phạm vi hiện dấu gạch ở tiền, trạng thái. Đơn chưa hoàn thành không hiện nhãn bảo hành (dữ liệu trả `null`, ghi "Không bảo hành" sẽ sai).
- Điểm chỉ hiện ở trang xem, không đếm từng dòng danh sách.

## Thử trên trang thật (24/12/2026)

Dùng khách có sẵn, chỉ xem, không sửa hay xóa. Tìm số không có: hiện câu "không tìm thấy trong phạm vi", địa chỉ trang không đổi. Trang xem và sửa ở 1280 và 375 không cuộn ngang; khách có tài khoản web thì ô số bị khóa kèm lý do; đơn đã hủy không ghi bảo hành. Chưa thử đơn nơi khác và xóa trên trang thật (chỉ kiểm bằng kiểm thử tự động).

Shield gộp quyền mặc định (`merge = true`), nên màn hình vai trò hiện thêm ô như "Tạo khách hàng"; `KhachHangPolicy` từ chối các quyền đó, riêng chủ vượt mọi quy tắc nhưng không có trang tạo.

## Phê duyệt

CON TỔNG giao, 24/12/2026: thiết kế đúng hợp đồng thì làm luôn.
