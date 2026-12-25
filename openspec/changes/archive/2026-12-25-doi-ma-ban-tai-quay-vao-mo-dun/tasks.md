## 1. Trước khi dời

- [x] 1.1 Chủ duyệt thiết kế, ghi câu xác nhận vào `design.md`
- [x] 1.2 Xác nhận việc bài viết đã lưu phiên bản và không con nào đang làm thẻ QUAY, NM-08, NM-09
- [x] 1.3 Ghi số đường dẫn và kết quả kiểm thử trước khi dời

## 2. Dời mã

- [x] 2.1 `git mv` 6 tệp, đổi `namespace`, thêm các dòng `use` theo bảng trong `design.md`
- [x] 2.2 Khai báo `discoverPages` cho `BanTaiQuay` ở `AdminPanelProvider`
- [x] 2.3 Sửa `AppServiceProvider`, `config/filament-shield.php`, `ban-hang.blade.php` và dòng `use` trong 6 tệp kiểm thử
- [x] 2.4 Xóa `.gitkeep` ở thư mục đã có tệp, chạy `composer dump-autoload`

## 3. Kiểm chứng

- [x] 3.1 Tìm tên đầy đủ cũ của 6 lớp trong toàn kho mã, không còn kết quả ngoài hồ sơ lưu trữ
- [x] 3.2 Số đường dẫn bằng mục 1.3; ba trang giữ địa chỉ
- [x] 3.3 `composer ci:check` đạt; kiểm thử tranh chấp ca làm đạt trên `khoinghiep_kiem_thu`
- [x] 3.4 Mở trình duyệt bằng tài khoản thu ngân mẫu ở một cửa hàng: mở ca, quét hàng vào giỏ, bấm liên kết sang "Ca làm", đóng ca, tra một hóa đơn; bằng tài khoản thủ kho: mở thẳng ba địa chỉ và bị từ chối

## 4. Tài liệu

- [x] 4.1 Sửa `docs/phan-he.md` (đoạn "Giữ nguyên cách xếp thư mục"), `docs/api-contract.md`, README của mô-đun
- [x] 4.2 Lưu trữ hồ sơ, chạy `openspec validate --all --strict`

## Kết quả (25/12/2026)

- Phần bài viết lưu ở `6ec43fa` trước khi dời.
- Số đường dẫn trước và sau đều 130. Không còn tên đầy đủ cũ trong mã, kiểm thử và tài liệu hiện hành.
- 541 kiểm thử: 521 đạt, 20 bỏ qua. Chạy chia bốn phần song song thay cho `composer ci:check`; một bài trượt vì các phần tranh nhau tệp giao diện tạm, chạy lại phần đó với thư mục tạm riêng thì đạt. Phân tích tĩnh và định dạng đạt.
- 19 kiểm thử ghi cùng lúc trong `GhiKhoCungLucTest`, gồm mở ca, đạt trên `khoinghiep_kiem_thu`.
- Trình duyệt, cơ sở dữ liệu SQLite riêng: thu ngân mở ca, thêm hàng vào giỏ bằng mã, bấm liên kết sang "Ca làm", đóng ca, tra hóa đơn theo số sê-ri. Thủ kho mở thẳng ba địa chỉ đều nhận mã 403.
- Chưa thử với máy quét thật.
