## 1. Trước khi dời

- [x] 1.1 Chủ duyệt thiết kế, ghi câu xác nhận vào `design.md`
- [x] 1.2 Xác nhận không ai đang làm thẻ KH, WEB-07 hoặc hồ sơ `diem-thanh-vien-trang-tai-khoan`

## 2. Dời mã

- [x] 2.1 `git mv` 9 tệp, đổi `namespace`, thêm các dòng `use` theo bảng trong `design.md`
- [x] 2.2 Khai báo `discoverResources` cho `KhachHang` ở `AdminPanelProvider`
- [x] 2.3 Sửa `AppServiceProvider`, `config/filament-shield.php`, hai tệp Blade và ba tệp kiểm thử
- [x] 2.4 Xóa `.gitkeep` ở thư mục đã có tệp, chạy `composer dump-autoload`

## 3. Kiểm chứng

- [x] 3.1 Tìm tên đầy đủ cũ của 9 lớp trong toàn kho mã, không còn kết quả ngoài hồ sơ lưu trữ
- [x] 3.2 Tổng số đường dẫn là 130; ba địa chỉ và quy tắc phân quyền đúng như bản dời thử
- [x] 3.3 Toàn bộ kiểm thử, phân tích tĩnh và định dạng đạt; kiểm thử ghi cùng lúc đạt trên `khoinghiep_kiem_thu`
- [x] 3.4 Trình duyệt: quản lý tìm, xem, sửa một khách trong phạm vi và bị từ chối với khách ngoài phạm vi; thủ kho mở thẳng `/admin/khach-hang` bị từ chối; khách gửi mã và xác minh số ở trang tài khoản

## 4. Tài liệu

- [x] 4.1 Sửa `docs/api-contract.md`, `docs/phan-he.md`, README chung và README của mô-đun
- [x] 4.2 Lưu trữ hồ sơ, chạy `openspec validate --all --strict`

## Kết quả (25/12/2026)

- Số đường dẫn trước và sau đều 130. Quy tắc phân quyền áp dụng là `App\Modules\KhachHang\Policies\KhachHangPolicy`. Không còn tên đầy đủ cũ ngoài hồ sơ lưu trữ.
- 542 kiểm thử: 522 đạt, 20 bỏ qua vì cần MariaDB. Cả 20 bài đó đạt trên `khoinghiep_kiem_thu`. Phân tích tĩnh và định dạng đạt.
- `XacNhanDonCungLucTest` trượt nếu chạy trên MariaDB, vì bài này tìm câu lệnh theo dấu nháy của SQLite; trên SQLite thì đạt. Không liên quan việc dời, chưa sửa.
- Trình duyệt, cơ sở dữ liệu SQLite riêng: quản lý xem danh sách, lịch sử mua, sửa và lưu địa chỉ khách; tìm số ngoài phạm vi thì báo không thấy, mở thẳng thì nhận mã 404. Thủ kho và thu ngân mở `/admin/khach-hang` nhận mã 403. Khách gửi mã và xác minh số được.
