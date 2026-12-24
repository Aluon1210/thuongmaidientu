## Context

Hợp đồng ở `docs/api-contract.md`, mục KH-01. Người dùng: quản lý và chủ, trên máy tính hoặc điện thoại, khi khách hỏi về lần mua trước.

## Decisions

- Tài nguyên Filament theo mẫu "Đơn trực tuyến": danh sách, xem, sửa. Không tạo, không xóa hàng loạt.
- Phạm vi nằm ở `getEloquentQuery()`, nên mở thẳng khách ngoài phạm vi ra 404. Không bật tìm kiếm chung.
- Từ khóa tìm không lên địa chỉ trang: khai lại `tableSearch` không có `#[Url]`.
- Lịch sử mua dùng giao diện riêng, chung phần nhãn bảo hành với "Tra cứu hóa đơn". Đơn ngoài phạm vi hiện dấu gạch ở tiền, trạng thái. Đơn chưa hoàn thành không hiện nhãn bảo hành (dữ liệu trả `null`, ghi "Không bảo hành" sẽ sai).
- Điểm chỉ hiện ở trang xem, không đếm từng dòng danh sách.

## Phê duyệt

CON TỔNG giao, 24/12/2026: thiết kế đúng hợp đồng thì làm luôn.
