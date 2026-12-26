# Danh sách việc

## 1. Chốt bảng màu và vai trò màu

- [x] 1.1 Trình bảng màu Cherry và trung tính trong `design.md`; người yêu cầu xác nhận triển khai bảng màu dự thảo và các điểm nhấn. Cherry `#A9566A` trên trắng đạt 4,97:1; các màu chữ và điều khiển sẽ được kiểm tra lại sau khi áp dụng.
- [x] 1.2 Đối chiếu điểm nhấn với biến màu trang bán hàng, Filament và Flux; các nút, lấy nét và trạng thái sẽ dùng màu trung tính hoặc màu ngữ nghĩa, không đổi hàng loạt sang Cherry.

## 2. Cập nhật trang bán hàng

- [x] 2.1 Cập nhật màu ở trang chủ, danh sách và chi tiết sản phẩm theo bảng đã duyệt; kiểm tra trên trang chạy thật rằng Cherry chỉ xuất hiện ở dấu nhận diện và một số chi tiết nhỏ, còn nền, nút thường và tình trạng hàng giữ đúng vai trò.
- [x] 2.2 Kiểm tra lấy nét bàn phím, liên kết, nút, trạng thái đang chọn và tương phản ở màn hình rộng lẫn điện thoại; xác nhận luồng trang chủ → danh mục → chi tiết → giỏ hàng không đổi.

## 3. Cập nhật trang quản trị

- [x] 3.1 Giữ màu `primary` của Filament ở tông trung tính và áp dụng Cherry cho chi tiết nhận diện nhỏ đã duyệt; mở trang tổng quan, trang sản phẩm và biểu mẫu để xác nhận không xuất hiện mảng Cherry hoặc màu trạng thái sai nghĩa.
- [x] 3.2 Kiểm tra điều khiển, lấy nét, lỗi biểu mẫu và trạng thái rỗng trên màn hình rộng lẫn điện thoại bằng tài khoản quản trị có quyền phù hợp; xác nhận số liệu, phạm vi đơn vị và thao tác hiện tại không đổi.

## 4. Đồng bộ tài liệu và rà soát tổng thể

- [x] 4.1 Cập nhật `tham-khao/README.md` và `tham-khao/giao-dien-mau/css/nen-tang.css`; mở bản mẫu để xác nhận màu và hướng dẫn sử dụng khớp bảng đã duyệt.
- [x] 4.2 Chạy `npm run build`, rà lại tương phản các cặp màu cuối cùng và đi lại các luồng bán hàng, quản trị đã nêu; ghi kết quả thực tế và xử lý mọi sai khác trước khi hoàn tất.
