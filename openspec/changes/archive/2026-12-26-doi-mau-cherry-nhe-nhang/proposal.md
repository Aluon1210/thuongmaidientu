# Đề xuất đổi màu giao diện theo hướng Cherry nhẹ nhàng

## Why

Giao diện hiện dùng màu nhấn cam ở trang bán hàng và hổ phách trong trang quản trị, chưa có một dấu ấn Cherry thống nhất. Người dùng muốn sắc đỏ Cherry xuất hiện tiết chế như một chi tiết thiết kế nhỏ, tạo nhận diện mà không làm tổng thể chói hoặc nặng màu.

## What Changes

- Thiết lập bảng màu dùng chung cho trang bán hàng và trang quản trị, với nền trung tính sáng và sắc Cherry trầm làm màu nhấn giới hạn.
- Chỉ dùng Cherry tại một số chi tiết nhận diện và tương tác được chọn; không tô đỏ diện rộng, toàn bộ điều hướng hoặc mọi nút.
- Giữ màu thành công, cảnh báo, lỗi và tình trạng hàng theo ý nghĩa riêng.
- Rà soát khả năng đọc, tương phản, trạng thái lấy nét và cách hiển thị trên màn hình nhỏ.
- Cập nhật tài liệu giao diện tham khảo để phản ánh hướng màu đã chọn.

## Năng lực

### Năng lực mới

- `nhan-dien-mau-sac`: Quy định cách dùng màu thương hiệu Cherry có chọn lọc, màu nền và màu trạng thái nhất quán trên trang bán hàng và trang quản trị.

### Năng lực được điều chỉnh

Không điều chỉnh yêu cầu nghiệp vụ hiện có về bán hàng, sản phẩm hay báo cáo. Các đặc tả chức năng hiện hữu giữ nguyên hành vi.

## Tác động

- Trang bán hàng: `resources/css/cua-hang.css` và các thành phần dùng biến màu trong trang chủ, danh sách và chi tiết sản phẩm.
- Trang quản trị: màu chính Filament trong `app/Providers/Filament/AdminPanelProvider.php`, biến màu Flux/Tailwind trong `resources/css/app.css` và các kiểu giao diện có màu khai báo trực tiếp.
- Tài liệu tham khảo: `tham-khao/README.md` và `tham-khao/giao-dien-mau/css/nen-tang.css`.
- Không đổi đường dẫn, dữ liệu, phân quyền, nghiệp vụ, bố cục hoặc luồng thao tác.
