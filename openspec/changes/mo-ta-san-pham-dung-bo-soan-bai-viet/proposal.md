# Mô tả sản phẩm dùng trình soạn bài viết

## Why

Người quản trị muốn viết một phần mô tả chi tiết ngay trong sản phẩm, có cùng thao tác định dạng và sắp xếp nội dung như bài viết. Khách đọc phần này bên dưới thông tin sản phẩm.

## What Changes

- Bật cấu hình soạn bài viết hiện có cho ô mô tả ở trang thêm và sửa sản phẩm: kéo thả khối, màu chữ, tô nền, căn lề, ảnh từ kho có mô tả và thay kích thước.
- Dùng chung cách lọc nội dung của bài viết khi hiển thị mô tả; tiếp tục đọc được mô tả văn bản cũ.
- Hướng dẫn ngay trên biểu mẫu rằng nội dung xuất hiện bên dưới sản phẩm; duy trì nút xem thêm và thu gọn hiện có.

## Năng lực

### Bổ sung

Không có năng lực độc lập mới.

### Điều chỉnh

- `quan-tri-san-pham`: soạn một mô tả chi tiết bằng trình soạn bài viết.
- `chi-tiet-san-pham`: hiển thị định dạng an toàn của mô tả chi tiết bên dưới sản phẩm.

## Phạm vi ảnh hưởng

Điểm vào là `/admin/san-pham/create` và trang sửa sản phẩm; người có quyền tương ứng tại đơn vị gốc soạn và lưu. Khách đọc tại `/san-pham/{duong_dan}`. Dùng lại `KhungSoan`, `NoiDungBaiViet`, kiểu trình bày `bai__noi-dung` và cột `san_pham.mo_ta`; không thêm trường mô tả ngắn hay bản ghi tin tức.

Nghiệm thu: lưu rồi mở lại giữ thứ tự, chữ và ảnh; trang khách giữ định dạng hợp lệ, loại mã chạy và kiểu dáng ngoài danh sách cho phép; mô tả cũ và rỗng vẫn hoạt động; quyền, giới hạn độ dài, trạng thái đăng và bài viết hiện có không bị hỏng.
