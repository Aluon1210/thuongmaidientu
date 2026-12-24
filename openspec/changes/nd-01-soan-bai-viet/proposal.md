## Why

Văn phòng phải tự soạn và đăng tin, trang chính sách để trang web đủ thông tin bắt buộc trước khi mở bán. Bảng `bai_viet` đã có nhưng chưa có mô hình, quyền hay phần xử lý nào (thẻ ND-01).

## What Changes

- **Tác nhân:** người có quyền soạn bài (mặc định chỉ chủ; vai trò khác do chủ tự tích), đang làm ở đơn vị gốc.
- Thêm mô hình `BaiViet` cho tin tức và trang tĩnh, quy tắc phân quyền, thùng rác và khôi phục.
- Trạng thái và hẹn giờ dùng chung với sản phẩm (một phần xử lý duy nhất).
- Truy vấn "bài đang hiện" và nội dung đã lọc để trang web dùng.
- Ảnh đang chèn trong nội dung một bài (kể cả bài trong thùng rác) không xóa được.
- **Không làm:** màn hình soạn và thùng rác (CON 1), chuyên mục (ND-02), trang tin trên trang web (ND-03, ND-04), đổi cấu trúc dữ liệu.
- **Nghiệm thu:** kiểm thử trạng thái, hẹn giờ, quyền, thùng rác, lọc nội dung, chặn xóa ảnh đạt.
