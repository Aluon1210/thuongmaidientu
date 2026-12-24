## Context

Người xử lý đơn mở đơn chờ xác nhận, thấy không làm được thì chuyển cho cửa hàng khác. Hợp đồng: `docs/api-contract.md`, mục WEB-04. Theo đúng kiểu các nút đang có ở `ViewDonHang`.

## Decisions

- Nút chỉ hiện khi đơn chờ xác nhận và `can('xuLy')`. Danh sách cửa hàng đọc khi mở hộp; mỗi dòng "tên · số km", gần khách trước.
- Không có cửa hàng: hộp ghi câu trong hợp đồng và không có nút chuyển.
- Cửa hàng hết hàng sau khi mở hộp, hoặc giá trị bị sửa tay: báo ngay ở ô chọn, hộp còn mở.
- Sau khi chuyển: còn quyền xem thì ở lại, không thì về danh sách kèm thông báo có tên cửa hàng mới.
- Màn hình nhớ cửa hàng đang xem. `XuLyDonHang` không tự nhận ra được việc bị chuyển vì Livewire đọc lại đơn ở mỗi yêu cầu, nên màn hình so sánh và báo "Đơn đã được chuyển sang cửa hàng khác.".

## Phê duyệt

CON TỔNG giao ngày 24/12/2026, căn cứ lời chủ ở phiên CON TỔNG: "theo dõi trello và agile scrum cho tôi , con nào xong thì tự động giao thêm việc hoặc tạo phiên làm viẹc mới mà không cần tôi duyệt". Thiết kế theo đúng hợp đồng thì làm luôn. Chủ chưa xem riêng thiết kế này.
