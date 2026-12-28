## Why

Người viết cần soạn bài như WordPress: kéo thả khối, định dạng chữ, chèn ảnh, xem trước bản nháp và chỉnh SEO ngay trên màn hình soạn (thẻ ND-08). Phần lớn đã có trong mã (`6ec43fa`) nhưng chưa có hồ sơ để chủ duyệt; rà soát còn thấy hai chỗ thiếu.

## What Changes

- **Tác nhân:** người có quyền tạo, sửa bài viết ở đơn vị gốc; vào từ `/admin/bai-viet`. Quyền giữ nguyên.
- **Ghi lại thiết kế đang chạy** (không viết lại): bố cục hai cột cùng kiểu trang soạn sản phẩm, hộp Đăng (Lưu nháp, Lưu chờ duyệt, Đăng hoặc Hẹn giờ, Cập nhật), kéo thả khối có nút ↑ ↓, thanh định dạng, hộp SEO có bản minh họa, xem trước, giữ địa chỉ cũ.
- **Bổ sung 1:** xem trước được bản nháp của trang tĩnh (trang tĩnh nay đã có địa chỉ công khai `/trang/...`).
- **Bổ sung 2:** ở điện thoại, cụm nút ⠿ ↑ ↓ xếp dọc để chữ không bị ép thành cột hẹp (ảnh hưởng cả ô mô tả sản phẩm vì dùng chung bộ soạn).
- **Không làm:** bình luận, thẻ gắn bài, lưu từng phiên bản nội dung; không đổi cơ sở dữ liệu.
- **Nghiệm thu:** gõ tiếng Việt không nhảy con trỏ; kéo thả rồi lưu, mở lại đúng thứ tự; người không có quyền không xem được bản nháp.
