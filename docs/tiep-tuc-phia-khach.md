# Tiếp tục công việc phía khách hàng

Đối chiếu ngày 24/12/2026 theo yêu cầu tiếp tục dựa trên OpenSpec, Agile/Scrum và Trello. Đây là ghi chép chuẩn bị, không thay thế trạng thái trên bảng hoặc trong tệp kế hoạch.

## Nguồn đã kiểm tra

- `openspec list --json` và hồ sơ `diem-thanh-vien-trang-tai-khoan`.
- `docs/ke-hoach-agile-scrum.md`, phần mục tiêu, quy trình, đợt 9 và danh mục phía khách hàng.
- Các hàng liên quan trong trang `Product Backlog` của `docs/ke-hoach-agile-scrum.xlsx`.
- `docs/phan-cong-the.md`, `docs/dieu-phoi.md` và hợp đồng ND-06 trong `docs/api-contract.md`.
- Đã mở [bảng Trello của dự án](https://trello.com/b/8NucHDJC), nhưng phiên trình duyệt yêu cầu đăng nhập. Đã bàn giao trình duyệt cho người dùng. Chưa đọc được mô tả, nhãn, bình luận hoặc danh sách việc hiện tại trên bảng.

## Công việc cần đối chiếu trên Trello

| Thẻ | Trạng thái trong Excel đã đọc | Phần việc phía khách hàng | Điều kiện trước khi nhận |
|---|---|---|---|
| ND-06 | Đang làm | Biểu mẫu gửi đánh giá sản phẩm | Kiểm tra phần giao diện đã có người nhận hay chưa. Hợp đồng gửi đã có trong `api-contract.md` |
| WEB-08 | Chưa làm | Chọn tỉnh, phường và dùng vị trí khi giao hàng | Đối chiếu QĐ-20 đã chốt và phạm vi máy chủ, giao diện trên thẻ |
| WEB-05 | Chờ nghiệm thu | Khách tự hủy đơn | Rà soát hoặc nghiệm thu theo thẻ, không mặc định cần viết lại |
| KH-02 | Chưa làm | Tích điểm từ đơn quầy và trực tuyến, bổ sung đơn cũ một lần | Kế hoạch yêu cầu QUAY-03, đang ghi Chưa làm trong Excel |
| KH-04 | Chưa làm | Hạng thành viên trên trang tài khoản | Phụ thuộc KH-02. QĐ-18 đã chốt mốc 5, 20, 50 triệu trong tài liệu phân công dù hàng Excel còn ghi mã quyết định |
| KH-05 | Chưa làm | Điểm chính xác sau trả hàng | Phụ thuộc KH-02 và QUAY-10 |
| WEB-07 | Chưa làm | Xác minh số bằng tin nhắn thật | QĐ-19 về nhà cung cấp còn cần chốt |
| ND-07 | Chưa làm | Bình luận dưới tin tức | Chờ ND-06, dùng lại nghiệp vụ gửi và duyệt |

Theo quy tắc mỗi phiên một thẻ, ưu tiên xem phần giao diện ND-06 đang dở trước khi nhận thêm WEB-08. Đây là thứ tự dự kiến từ nguồn cục bộ, phải đối chiếu người đang làm và bình luận trên Trello trước khi thực hiện.

## Liên hệ với đề xuất điểm thành viên

Hồ sơ `diem-thanh-vien-trang-tai-khoan` mới chỉ đề xuất tra cứu điểm, hạng và lịch sử. Trước khi triển khai cần ghép phạm vi hạng với KH-04, tránh tạo phần tính hạng riêng trùng với phần tại quầy. Hồ sơ này chưa bao gồm toàn bộ tiêu chí KH-02 về tích điểm khi hoàn thành đơn và bổ sung đơn cũ một lần. Cần xử lý theo đúng phụ thuộc của kế hoạch hoặc có quyết định đổi thứ tự từ chủ sản phẩm.

Không ghi nhận yêu cầu tiếp tục chung thành phê duyệt mọi quyết định nghiệp vụ chưa chốt. Không tự đổi thẻ sang Chờ nghiệm thu hoặc Increment khi chưa có bằng chứng.

## Khi có quyền đọc bảng

1. Đọc mô tả, danh sách việc, nhãn và bình luận của thẻ phù hợp, xác định phần chưa có người làm.
2. Chọn đúng hồ sơ OpenSpec và đối chiếu phê duyệt đã có, trình phần thiết kế còn thiếu nếu cần.
3. Thực hiện từng mục, kiểm thử qua điểm vào thật và ghi bằng chứng.
4. Chạy bộ kiểm tra chung, dựng giao diện khi có thay đổi, cập nhật tài liệu và trạng thái đúng phạm vi được giao. Chỉ chủ sản phẩm chuyển sang Increment.

Chưa thay đổi mã ứng dụng hoặc trạng thái Trello trong lượt đối chiếu này.

## Kiểm tra bổ sung sau khi người dùng báo đăng nhập

Công cụ trình duyệt hiện dùng một hồ sơ trình duyệt riêng. Danh sách thẻ Trello mà công cụ nhìn thấy chỉ có trang yêu cầu đăng nhập, chưa thấy bảng đã đăng nhập của người dùng. Chưa xác định được cửa sổ người dùng thao tác có cùng hồ sơ với công cụ. Cần đối chiếu tên hồ sơ, không tiếp tục yêu cầu đăng nhập lặp lại khi chưa xác định đúng cửa sổ.

Đã đối chiếu thêm ND-06 trong mã hiện tại. `GuiDanhGia` và hợp đồng gửi đã có; `resources/views/pages/⚡san-pham.blade.php` mới hiển thị đánh giá đã duyệt, chưa có biểu mẫu gửi. Hồ sơ lưu trữ `2026-12-24-nd-06-danh-gia` ghi phê duyệt phần nghiệp vụ gửi, duyệt, chặn rác và quyền, chưa mô tả bố cục biểu mẫu phía khách. Cần đối chiếu phần giao diện và phân công hiện tại trước khi triển khai. Không coi hồ sơ nghiệp vụ đã lưu trữ là bằng chứng toàn bộ thẻ ND-06 đã hoàn thành.
