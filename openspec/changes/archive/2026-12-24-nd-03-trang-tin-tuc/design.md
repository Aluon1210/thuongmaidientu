## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Dùng lại: `App\Support\TinTuc` (truy vấn duy nhất), khung `layouts::cua-hang`, `x-dau-trang`, các lớp `khung`, `duong-dan`, `dau-muc`, `trong`, `nut` của `cua-hang.css`, `DonCuaKhach::ngay` cho giờ cửa hàng. Đã nạp kỹ năng `thiet-ke-chuc-nang`.

## Quyết định

- **Đường dẫn:** `/tin-tuc`, `/tin-tuc/chuyen-muc/{duongDan}`, `/tin-tuc/{duongDan}`.
- **Trang Blade qua bộ điều khiển**, không Livewire: trang chỉ đọc. Không bắt lỗi không tìm thấy, không lưu đệm.
- **Danh sách:** lưới thẻ (ảnh, giờ đăng, tiêu đề); bài không có ảnh vẫn giữ thẻ. Phân trang bằng "Trang trước", "Trang sau" và số trang.
- **Bài:** đường dẫn vị trí, tiêu đề, giờ đăng, chuyên mục (liên kết), ảnh đại diện nếu có, nội dung `noiDungHien()`.
- **Đầu trang:** liên kết "Tin tức" cạnh Giỏ hàng; màn hình hẹp chỉ còn biểu tượng, có nhãn cho trình đọc màn hình.
- **Trang chủ:** khối "Tin mới" 3 bài trước danh sách cửa hàng, ẩn khi chưa có tin.
- **Rỗng:** "Chưa có tin nào", "Chuyên mục này chưa có bài"; số trang quá cuối thì có liên kết về trang đầu.

## Dữ liệu, rủi ro, phục hồi

Không đổi cấu trúc, không ghi dữ liệu. Quay lui bằng cách bỏ đường dẫn và khung nhìn.

## Thử trên trang thật (24/12/2026)

- 1440, 375 và 320 điểm ảnh: không cuộn ngang; đường dẫn dài, bảng, tiêu đề dài không tràn.
- 320 điểm ảnh: liên kết mới đẩy Giỏ hàng xuống dòng ở trang chủ; đã cho ô khu vực co lại dưới 360. Tên khu vực bị cắt ngắn hơn.
- Phân trang, trang chuyên mục, bấm sang Giỏ hàng rồi quay lại chạy được; bài hẹn giờ tự hiện đúng giờ.
- Trình duyệt trong ứng dụng chặn máy chủ Vite đang bật nên chèn CSS đã build để xem. Chưa thử trên điện thoại thật.
- Dữ liệu thử: 12 bài "Thử ND-03" đã vào thùng rác; chuyên mục và ảnh thử đã xóa.

## Phê duyệt

CON TỔNG duyệt thay chủ, 24/12/2026.
