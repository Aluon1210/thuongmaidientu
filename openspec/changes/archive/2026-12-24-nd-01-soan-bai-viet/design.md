## Khảo sát và tái dùng

- Cách đăng của sản phẩm nằm trong `SanPham` (ba trạng thái, `da_dang` thiếu `dang_luc` thì lấy giờ hiện tại): chuyển sang `App\Concerns\DangLenWeb`, sản phẩm và bài viết cùng dùng.
- Quyền: `DanhMucPolicy` (xem theo quyền; tạo, sửa, xóa cần thêm đơn vị gốc). Bài viết thêm `restore` cùng điều kiện; không có xóa hẳn.
- Chặn xóa ảnh: `Anh::dangDung()`. Nội dung chỉ giữ đường dẫn tệp nên dò theo tên tệp (ULID, duy nhất) của ảnh gốc và ảnh thu nhỏ, gồm cả bài trong thùng rác.
- Lọc mã: bộ lọc HTML Filament đã cài (`Str::sanitizeHtml`), không thêm thư viện.

## Quyết định

- Chưa có màn hình nên khai tạm 6 quyền `BaiViet` ở `custom_permissions`.
- Không có quyền "đăng" riêng, giống sản phẩm: ai sửa được thì đổi được sang đã đăng; "chờ duyệt" là nhãn để người khác xem trước.
- Nội dung lưu nguyên, chỉ lọc lúc hiện (`BaiViet::noiDungHien()`). Bộ lọc cắt phần quá 500.000 byte nên chặn ngay lúc lưu.
- Bộ lọc giữ thuộc tính `style`, `class` (trình soạn thảo cần); người soạn có thể làm lệch bố cục trang nhưng không chạy được mã.
- `nguoi_viet_id` lấy người đang đăng nhập lúc tạo, không nhận từ biểu mẫu.
- Không đổi cấu trúc dữ liệu, không thêm quyền vào vai trò mặc định.

## Phê duyệt

Chủ cho CON 2 tự làm ("TỰ ĐỘNG LÀM CHO TÔI"); CON TỔNG giao thẻ và phạm vi mục 1, 3, 5, 6 ngày 24/12/2026.
