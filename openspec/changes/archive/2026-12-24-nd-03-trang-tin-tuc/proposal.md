## Why

Văn phòng đã soạn, duyệt và hẹn giờ được tin (ND-01, ND-02) và máy chủ đã có truy vấn `App\Support\TinTuc`, nhưng khách chưa đọc được tin trên trang web.

## What Changes

- Trang danh sách tin, trang theo chuyên mục và trang chi tiết bài (mục 1, 2 của thẻ).
- Liên kết "Tin tức" ở đầu trang khách và khối "Tin mới" ở trang chủ (mục 3).

**Tác nhân:** khách xem trang web, không cần đăng nhập. **Vào từ đâu:** liên kết đầu trang, khối trang chủ, liên kết chuyên mục trong bài. **Tiêu chí nghiệm thu:** mới nhất trước, có phân trang; bản nháp, bài chờ duyệt, bài chưa đến giờ và bài trong thùng rác báo không tìm thấy.

**Ngoài phạm vi:** sơ đồ trang và dữ liệu cho công cụ tìm kiếm (ND-05), bình luận (ND-07), trang chính sách (ND-04), trang liệt kê chuyên mục.

## Năng lực bị đổi

- `bai-viet-tin-tuc`

## Ảnh hưởng

`routes/web.php`, bộ điều khiển mới, khung nhìn trang khách (đầu trang chung, trang chủ), `resources/css/cua-hang.css`, `tests/`. Không đổi cấu trúc dữ liệu, không thêm thư viện.
