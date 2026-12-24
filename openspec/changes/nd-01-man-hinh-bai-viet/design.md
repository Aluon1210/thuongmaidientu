## Khảo sát

`CodeGraph` không kết nối được nên tìm bằng tìm kiếm văn bản. Áp dụng kỹ năng `thiet-ke-chuc-nang`. Theo `SanPhamForm` (đường dẫn, trạng thái, giờ đăng, chọn ảnh); quyền do `BaiVietPolicy`; lọc HTML và chặn xóa ảnh đã có ở máy chủ. Chèn ảnh theo cách `AttachFilesAction` của Filament (lệnh `insertContent`).

## Màn hình

- **Danh sách** (nhóm "Nội dung"): tiêu đề, loại, trạng thái ("Hẹn giờ" khi đã đăng mà chưa đến giờ), thời điểm đăng, người viết; lọc loại, trạng thái, thùng rác.
- **Soạn, sửa:** loại, tiêu đề, đường dẫn tự tạo và sửa được, nội dung, trạng thái, thời điểm đăng (giờ Việt Nam), ảnh đại diện.
- **Chèn ảnh:** nút trên thanh công cụ, chọn ảnh trong kho; tắt tải tệp trực tiếp.
- **Thùng rác:** xóa, khôi phục. Không xóa hẳn, không thao tác hàng loạt.
- Chỉ có quyền xem thì mở bài ở hộp thoại chỉ đọc.

## Quyền, rủi ro, quay lui

Không thêm quyền; sáu quyền `BaiViet` chuyển từ khai tay sang tài nguyên. Ảnh chèn giữ đường dẫn đầy đủ theo `APP_URL`: đổi tên miền thì ảnh trong bài cũ hỏng. Quay lui bằng cách gỡ mã.

## Phê duyệt

**Đã duyệt:** người yêu cầu đồng ý trực tiếp trong phiên ngày 24/12/2026 ("Đồng ý làm"), được thử ảnh trên trang thật, bài thử để bản nháp.
