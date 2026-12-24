## Why

Trang thêm sản phẩm là một biểu mẫu dài xếp dọc, mô tả chỉ nhận chữ thường và mỗi biến thể phải gõ tay. Chủ doanh nghiệp muốn thêm sản phẩm theo cách quen thuộc của WordPress.

## What Changes

- **Tác nhân:** người có quyền tạo, sửa sản phẩm đang làm ở đơn vị gốc. Vào từ `/admin/san-pham`, bấm tạo mới hoặc mở một sản phẩm. Quyền giữ nguyên.
- Trang thêm và trang sửa dùng chung bố cục hai cột: nội dung bên trái; hộp Đăng, nhóm hàng, ảnh sản phẩm, album bên phải. Màn hình hẹp thì xếp một cột.
- Hộp Đăng có nút "Lưu nháp" và "Đăng"; sản phẩm đã đăng thì có nút "Cập nhật".
- Mô tả soạn có định dạng, chèn được ảnh từ kho.
- Tạo biến thể hàng loạt từ giá trị thuộc tính, kèm mã hàng gợi ý và giá chung.
- Thêm nhóm hàng, tải nhiều ảnh vào album ngay trong biểu mẫu.
- Hộp SEO: tiêu đề và mô tả riêng cho máy tìm kiếm, lưu ở bảng `seo` có sẵn.
- **Luồng khác chịu tác động:** trang sản phẩm phía khách (hiện mô tả có định dạng, thẻ SEO), kho ảnh (chặn xóa ảnh đang chèn trong mô tả), khung soạn bài viết (dùng chung phần xử lý).
- **Không làm:** giá khuyến mãi (nghiệp vụ chốt một giá chung), mô tả ngắn, thẻ sản phẩm, đổi cấu trúc dữ liệu.
- **Nghiệm thu:** tạo được sản phẩm nhiều biến thể có ảnh, đăng rồi thấy đúng trên trang khách; mô tả cũ vẫn hiện đúng.
