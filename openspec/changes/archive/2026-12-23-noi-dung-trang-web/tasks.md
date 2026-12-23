# Danh sách việc

Chỉ bắt đầu sau khi mục **Phê duyệt** trong `design.md` đã ghi xác nhận của chủ doanh nghiệp. Mọi lệnh `php` chạy bằng PHP 8.5 của Herd. Cột, khóa và chỉ mục theo mục "Danh sách bảng và cột" của `design.md`; mọi khóa ngoại ghi rõ bảng được trỏ (`constrained('ten_bang')`). Tài liệu và chú thích viết theo mục Ngôn ngữ trong `AGENTS.md`.

## 1. Tệp thay đổi cơ sở dữ liệu

- [x] 1.1 Viết `database/migrations/2026_12_22_130000_tao_bang_noi_dung_trang_web.php`: tạo `album_anh`, `anh`; thêm cột vào `san_pham`, `nhom_hang`, `bien_the`; tạo `san_pham_anh`, `chuyen_muc`, `bai_viet`, `bai_viet_chuyen_muc`, `binh_luan`, `danh_gia`; `down()` gỡ theo thứ tự ngược. Kiểm tra trên MariaDB: `php artisan migrate` tạo đủ bảng, `php artisan db:table bai_viet` hiện đúng cột và chỉ mục, `php artisan migrate:rollback --step=1` gỡ hết bảng mới và cột mới, rồi `php artisan migrate` chạy lại được.

## 2. Kiểm thử ràng buộc

- [x] 2.1 Thêm vào `tests/Feature/DatabaseSchemaTest.php` phần nội dung trang web: trùng `duong_dan` của `bai_viet` (kể cả bài đã xóa mềm), `chuyen_muc`, `nhom_hang` bị từ chối và nhiều nhóm hàng chưa có đường dẫn vẫn lưu được; gắn trùng chuyên mục bị từ chối; chặn xóa chuyên mục còn bài hoặc còn chuyên mục con; chặn xóa người dùng là người viết bài; xóa hẳn bài viết thì mất bình luận và liên kết, chuyên mục còn; xóa sản phẩm thì mất đánh giá và bộ ảnh, ảnh còn trong kho; chặn xóa ảnh đang là ảnh đại diện của sản phẩm, của bài viết, ảnh biến thể hoặc nằm trong bộ ảnh; gắn trùng ảnh vào bộ ảnh của cùng sản phẩm bị từ chối; xóa album thì ảnh còn và `album_anh_id` trống; xóa tài khoản thì bình luận, đánh giá còn và `tai_khoan_id` trống; giá trị mặc định theo tiêu chí nghiệm thu 4. Kiểm tra `php artisan test --filter=DatabaseSchemaTest` đạt.

## 3. Tài liệu

- [x] 3.1 Cập nhật `docs/co-so-du-lieu.md`: thêm `deleted_at` vào danh sách giữ tên tiếng Anh, thêm các ngoại lệ xóa theo và để trống khi xóa, mục 4.6 "Nội dung trang web" có sơ đồ Mermaid, điều kiện "đang hiện", mã trạng thái, kho ảnh (`anh` có một tệp trong `media`, bộ sưu tập `tep`; ảnh đang dùng không xóa được) và tên ngắn cho quan hệ đa hình; thêm cột mới và `san_pham_anh` vào sơ đồ 4.2. Hiển thị sơ đồ chưa kiểm tra được, xem "Kết quả kiểm tra" trong `design.md`.
- [x] 3.2 Thêm `deleted_at` vào danh sách giữ nguyên trong mục Ngôn ngữ của `AGENTS.md`.
- [x] 3.3 Cập nhật `docs/nghiep-vu.md`: mục 4 (ảnh đại diện, bộ ảnh, ảnh biến thể chọn từ kho ảnh dùng chung có album), mục 7 (trang web có tin tức, trang tĩnh, bình luận và đánh giá có duyệt, sản phẩm có trạng thái đăng), mục 13 (thêm cơ sở dữ liệu nội dung trang web vào giai đoạn 5), mục 14 (thẻ, nổi bật, trả lời lồng nhau chưa làm); kiểm tra bằng cách đọc lại các mục đó.

## 4. Kiểm tra tổng

- [x] 4.1 Trên MariaDB: `php artisan migrate:fresh --seed` thành công; ghi kết quả vào `design.md`.
- [x] 4.2 Chạy `composer ci:check` (Pint, PHPStan, toàn bộ kiểm thử); kiểm tra đạt và không thêm lỗi mới; ghi lệnh và kết quả vào `design.md`.

## Việc sau khi hoàn tất

- Sau khi rà soát xong: `openspec archive noi-dung-trang-web` để lưu trữ hồ sơ, rồi `openspec validate --all --strict`.
- Chỉ lưu phiên bản (commit) khi chủ doanh nghiệp yêu cầu.
