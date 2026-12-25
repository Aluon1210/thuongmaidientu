## Why

Khách đọc tin chưa có chỗ hỏi hay góp ý. Bảng `binh_luan` đã có, chưa có mã dùng.

## What Changes

- Khách vãng lai hoặc có tài khoản bình luận dưới tin tức; duyệt xong mới hiện, cửa hàng trả lời một lần.
- Màn hình duyệt đánh giá có thêm thẻ "Bình luận" (`/admin/binh-luan`). Mục menu đổi thành "Đánh giá, bình luận".
- **Quyền mới:** `ViewAny`, `View`, `Update`, `Delete:BinhLuan`, chỉ có tác dụng ở đơn vị gốc; không vai trò mẫu nào có.
- **Không làm:** trả lời nhiều tầng, thích, nút xóa, đổi cơ sở dữ liệu.
- **Nghiệm thu:** trang tĩnh không có biểu mẫu và máy chủ từ chối; chưa duyệt không hiện; không lộ email.

## Capabilities

### New Capabilities

- `binh-luan-tin-tuc`: gửi, duyệt và trả lời bình luận dưới tin tức.

## Impact

Mô-đun `NoiDung`, `tin-tuc/bai.blade.php`, biểu mẫu đánh giá ở trang sản phẩm (tách phần người gửi dùng chung), `config/filament-shield.php`.
