# Danh sách việc

Chỉ bắt đầu sau khi mục **Phê duyệt** trong `design.md` đã ghi xác nhận của chủ doanh nghiệp. Mọi lệnh `php` chạy bằng PHP 8.5 của Herd. Cột, khóa và chỉ mục của từng bảng theo mục 2 và 11 của `design.md`; mọi khóa ngoại ghi rõ bảng được trỏ (`constrained('ten_bang')`) theo mục 12. Tài liệu và chú thích viết theo mục Ngôn ngữ trong `AGENTS.md`.

## 1. Danh mục sản phẩm

- [x] 1.1 Viết `database/migrations/2026_12_22_120000_tao_bang_danh_muc_san_pham.php` (`nhom_hang`, `san_pham`, `bien_the`); kiểm tra `php artisan migrate` tạo đủ 3 bảng trên MariaDB và `php artisan migrate:rollback --step=1` gỡ hết.
- [x] 1.2 Tạo `tests/Feature/DatabaseSchemaTest.php` với các kiểm thử: trùng `ma_hang` bị từ chối, trùng `ma_vach` bị từ chối, hai biến thể không có mã vạch vẫn lưu được, trùng `duong_dan` bị từ chối, xóa nhóm hàng còn sản phẩm bị từ chối, sản phẩm mới có `so_thang_bao_hanh` là 0 và `thue_suat` là `10`; kiểm tra `php artisan test --filter=DatabaseSchemaTest` đạt.
- [ ] 1.3 Tạo `docs/co-so-du-lieu.md` gồm quy ước đặt tên, lưu ý khi viết lớp dữ liệu, các bước thêm bảng hoặc cột (mục 12 của thiết kế) và sơ đồ Mermaid phần danh mục; thêm một dòng trỏ tới tài liệu này ở mục 16.3 của `docs/nghiep-vu.md`; kiểm tra sơ đồ hiển thị được trong trình xem Markdown.

## 2. Kho, nhà cung cấp, chuyển kho, kiểm kê

- [x] 2.1 Viết `database/migrations/2026_12_22_120100_tao_bang_kho.php` (10 bảng); kiểm tra chạy và quay lui một bước trên MariaDB như 1.1.
- [x] 2.2 Thêm vào `DatabaseSchemaTest`: trùng dòng tồn cùng đơn vị và biến thể bị từ chối, trùng biến thể trong một phiếu kiểm kê bị từ chối, xóa biến thể đã có dòng tồn bị từ chối, xóa đơn vị đã có dòng tồn bị từ chối, xóa nhà cung cấp đã có phiếu nhập hàng bị từ chối; kiểm tra các kiểm thử đạt.
- [ ] 2.3 Thêm phần kho vào sơ đồ trong `docs/co-so-du-lieu.md`, kèm quy tắc đối soát `ton_kho.so_luong` = tổng `bien_dong_kho.so_luong`; kiểm tra sơ đồ hiển thị được.

## 3. Khách hàng

- [x] 3.1 Viết `database/migrations/2026_12_22_120200_tao_bang_khach_hang.php`; kiểm tra chạy và quay lui một bước trên MariaDB.
- [x] 3.2 Thêm vào `DatabaseSchemaTest`: trùng số điện thoại bị từ chối, xóa tài khoản trang web thì `khach_hang.tai_khoan_id` thành trống và khách vẫn còn; kiểm tra các kiểm thử đạt.
- [ ] 3.3 Thêm bảng khách hàng vào sơ đồ trong `docs/co-so-du-lieu.md`; kiểm tra sơ đồ hiển thị được.

## 4. Bán hàng, thanh toán, ca, lịch sử điểm

- [x] 4.1 Viết `database/migrations/2026_12_22_120300_tao_bang_ban_hang.php` (`ca_lam`, `don_hang`, `chi_tiet_don_hang`, `thanh_toan`, `lich_su_diem`, thêm `users.ma_pin`); kiểm tra chạy và quay lui một bước trên MariaDB, sau khi quay lui bảng `users` không còn `ma_pin`.
- [x] 4.2 Thêm vào `DatabaseSchemaTest`: trùng `ma_giao_dich` bị từ chối, xóa người dùng là người bán của một đơn bị từ chối, xóa khách đã có đơn bị từ chối, xóa biến thể đã có dòng chi tiết đơn bị từ chối, xóa cửa hàng đã có ca bị từ chối, hai dòng chi tiết đơn cùng `so_seri` vẫn lưu được (máy trả lại rồi bán lại); kiểm tra các kiểm thử đạt.
- [ ] 4.3 Thêm phần bán hàng vào sơ đồ trong `docs/co-so-du-lieu.md`, kèm quy ước đơn trả mang số âm, các cột bảo hành, số sê-ri, thuế suất và ba cách tra cứu đơn; kiểm tra sơ đồ hiển thị được.
- [ ] 4.4 Cập nhật `docs/nghiep-vu.md`: mục 4 (thời hạn bảo hành, thuế suất), mục 6 (số sê-ri lúc bán, bắt buộc số điện thoại với hàng bảo hành, mã vạch mã đơn trên hóa đơn giấy), mục 3.3 (ngoại lệ tra cứu hóa đơn ở mọi cửa hàng), mục 12 và 15 (thuế suất, câu hỏi cho kế toán); đồng thời chuyển các từ tiếng Anh còn lại trong tài liệu sang tiếng Việt; kiểm tra bằng cách đọc lại các mục đó.

## 5. Kiểm tra tổng

- [ ] 5.1 Trên MariaDB: `php artisan migrate:fresh --seed` thành công, `php artisan migrate:rollback --step=4` rồi `php artisan migrate` thành công; ghi kết quả vào `design.md`.
- [ ] 5.2 Chạy `php artisan test` (toàn bộ, SQLite), `vendor/bin/pint --test` trên các tệp mới và `vendor/bin/phpstan analyse`; kiểm tra các kiểm thử đạt và không thêm lỗi mới ngoài 2 lỗi cấu hình có từ trước; ghi lệnh và kết quả.

## Việc sau khi hoàn tất

- Sau khi rà soát xong: `openspec archive thiet-ke-co-so-du-lieu` để lưu trữ hồ sơ, rồi `openspec validate --all --strict`.
- Chỉ lưu phiên bản (commit) khi chủ doanh nghiệp yêu cầu.
