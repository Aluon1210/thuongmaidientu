# Thiết kế

## Bối cảnh

Lý do và phạm vi: xem `proposal.md`. Hành vi cần có: xem `specs/`.

**Khảo sát mã nguồn (theo AGENTS.md, ngày 22/12/2026):**

- Máy chủ công cụ CodeGraph không kết nối được trong phiên này, nên dùng tìm kiếm thông thường và đọc trực tiếp mã.
- `san_pham`, `nhom_hang`, `bien_the` do `2026_12_22_120000_tao_bang_danh_muc_san_pham.php` tạo. Chưa có lớp dữ liệu nào cho các bảng giai đoạn 2–5 (`app/Models` chỉ có `OrgUnit`, `Role`, `StaffAssignment`, `User`), chưa có màn hình, chưa có dữ liệu thật.
- Đã có sẵn và chưa dùng: bảng `seo` (`ralphjsmit/laravel-seo`, liên kết đa hình `model_type`, `model_id`, có `title`, `description`, `image`, `robots`, `canonical_url`), bảng `media` (`spatie/laravel-medialibrary`), `activity_log` (`spatie/laravel-activitylog`), `spatie/laravel-sluggable`, `spatie/laravel-sitemap`, `spatie/laravel-honeypot`.
- Kiểm thử ràng buộc nằm trong `tests/Feature/DatabaseSchemaTest.php`, ghi thẳng bằng `DB::table` trên SQLite trong bộ nhớ có bật khóa ngoại.
- `khach_hang.tai_khoan_id` trỏ `users` và để trống khi tài khoản bị xóa: tài khoản khách trên trang web cũng là dòng `users`.
- `AppServiceProvider` chưa khai báo bảng ánh xạ tên ngắn cho quan hệ đa hình.

**Dùng lại được (không thêm cột):**

| Nhu cầu kiểu WordPress | Dùng |
|---|---|
| Lưu tệp ảnh, tạo ảnh thu nhỏ | Bảng `media`, gắn với từng dòng `anh` của kho ảnh (bộ sưu tập `tep`, một tệp mỗi ảnh); xem quyết định 8 |
| Tiêu đề, mô tả, ảnh chia sẻ, chặn lập chỉ mục cho SEO | Bảng `seo`, cho sản phẩm, bài viết, nhóm hàng, chuyên mục |
| Bản sửa đổi, ai sửa lúc nào | `activity_log` khi có lớp dữ liệu |
| Tạo đường dẫn từ tiêu đề | `spatie/laravel-sluggable` khi có lớp dữ liệu |
| Sơ đồ trang web | `spatie/laravel-sitemap`, đọc các bản ghi đang hiện |
| Chặn máy gửi bình luận rác (khách vãng lai được gửi) | `spatie/laravel-honeypot` trên biểu mẫu |

**Nơi gọi bị ảnh hưởng:**

- Xóa người dùng ở trang Nhân viên (`EditUser`, `User::booted()`): thêm một chỗ chặn xóa mới là người viết bài (`bai_viet.nguoi_viet_id`). Giống ghi chú của thay đổi `thiet-ke-co-so-du-lieu`, giai đoạn đầu tiên ghi dữ liệu vào bảng này phải báo lỗi dễ hiểu thay vì lỗi cơ sở dữ liệu.
- Khách tự xóa tài khoản trang web (`⚡delete-user-modal`): không bị chặn, bình luận và đánh giá chỉ mất liên kết tài khoản.
- Chưa nơi nào đọc hoặc ghi `san_pham`, `nhom_hang`, nên thêm cột không đổi hành vi hiện có.

## Mục tiêu và ngoài phạm vi

**Mục tiêu:**

- Đủ bảng để làm màn hình quản lý sản phẩm, bài viết, kho ảnh, bình luận, đánh giá và trang web theo kiểu WordPress mà không phải đổi cột đã có.
- Ràng buộc đường dẫn không trùng, chặn xóa và xóa theo nằm ở cơ sở dữ liệu.
- Chạy giống nhau trên MariaDB và SQLite.
- Ít bảng, ít cột nhất đủ cho những gì đã yêu cầu.

**Ngoài phạm vi:** lớp dữ liệu, trang quản trị Filament, quy tắc phân quyền, giao diện trang web, việc tính điểm đánh giá trung bình, và các mục "ngoài phạm vi" ở `proposal.md`.

## Quyết định

### 1. Giữ bảng riêng từng loại, mượn cách quản lý của WordPress

WordPress lưu mọi thứ trong một bảng bài đăng có cột loại và một bảng khóa – giá trị cho thuộc tính phụ. Không làm theo cấu trúc đó: sản phẩm đã có biến thể, tồn kho, đơn hàng trỏ vào bằng khóa ngoại, và bảng khóa – giá trị không có ràng buộc kiểu dữ liệu. Mỗi loại nội dung là một bảng có cột rõ ràng; cách quản lý (nháp, chờ duyệt, đăng, hẹn giờ, thùng rác, chuyên mục, ảnh đại diện, SEO, bình luận có duyệt) đi theo WordPress.

| WordPress | Ở đây |
|---|---|
| Bài viết (`post`) và trang (`page`) | `bai_viet` với `loai` = `bai_viet` hoặc `trang` |
| Sản phẩm WooCommerce | `san_pham` có sẵn, thêm `trang_thai`, `dang_luc` |
| Danh mục sản phẩm | `nhom_hang` có sẵn, thêm `duong_dan` |
| Chuyên mục (`category`) | `chuyen_muc` + `bai_viet_chuyen_muc` |
| Trạng thái `draft`, `pending`, `publish`, `future` | `ban_nhap`, `cho_duyet`, `da_dang`; hẹn giờ = `da_dang` + `dang_luc` ở tương lai |
| Thùng rác | Xóa mềm (`deleted_at`) cho `bai_viet` |
| Bình luận | `binh_luan` |
| Đánh giá WooCommerce | `danh_gia` |
| Thư viện Media, ảnh đại diện, bộ ảnh sản phẩm, ảnh biến thể | Kho `anh` + `album_anh`; `anh_dai_dien_id`, `san_pham_anh`, `bien_the.anh_id` |

*Phương án khác:* một bảng `bai_dang` chung cho sản phẩm và bài viết kiểu WordPress. Bỏ vì phải bỏ hoặc nhân đôi `san_pham` và mất khóa ngoại từ biến thể, tồn kho, đơn hàng.

### 2. Hẹn giờ bằng thời điểm đăng, không cần lệnh chạy định kỳ

Đang hiện trên trang web = `trang_thai = 'da_dang'` và `dang_luc <= hiện tại` (bài viết thêm điều kiện chưa xóa mềm, sản phẩm thêm `dang_hoat_dong`). Không có trạng thái "đã lên lịch" riêng nên không cần tác vụ định kỳ đổi trạng thái lúc đến giờ; giao diện quản trị hiện "Đã lên lịch" khi `da_dang` và `dang_luc` ở tương lai. Khi chuyển sang `da_dang` mà không chọn giờ, nghiệp vụ điền `dang_luc` bằng thời điểm hiện tại.

`cho_duyet` dành cho người được soạn mà không được đăng (quy tắc phân quyền làm ở giai đoạn có màn hình). Trạng thái mới chỉ là một mã chuỗi mới, không cần tệp thay đổi.

### 3. Sản phẩm không có thùng rác

Đặc tả hiện hành đã chốt "ngừng bán thì tắt, không xóa". Sản phẩm muốn gỡ khỏi trang web thì về `ban_nhap` hoặc tắt `dang_hoat_dong`; không thêm xóa mềm để khỏi có hai cách tắt sản phẩm. Bài viết không có chứng từ nào trỏ vào nên dùng thùng rác như WordPress.

### 4. Tên cột xóa mềm giữ `deleted_at`

`deleted_at` là cột Laravel tự điền khi xóa mềm, cùng họ với `created_at`, `updated_at`. Giữ tên tiếng Anh, bổ sung vào danh sách giữ nguyên trong `AGENTS.md` và `docs/co-so-du-lieu.md`.

### 5. Bình luận và đánh giá: hai bảng cùng một kiểu

Bình luận thuộc bài viết, đánh giá thuộc sản phẩm và có số sao; mỗi bảng một khóa ngoại bắt buộc thay vì một bảng có hai khóa ngoại cho phép trống. Hai bảng có cùng các cột còn lại:

- Trạng thái `cho_duyet` (mặc định), `da_duyet`, `thu_rac`. Xóa là xóa hẳn.
- Cửa hàng trả lời một lần: `tra_loi`, `tra_loi_luc`. Không làm trả lời lồng nhau.
- Người gửi: `tai_khoan_id` (để trống khi tài khoản bị xóa, như `khach_hang.tai_khoan_id`), `ho_ten` luôn lưu để còn hiện sau khi tài khoản bị xóa, `email` cho khách vãng lai (chủ doanh nghiệp chọn cho khách vãng lai gửi). Không lưu địa chỉ IP.

Điểm trung bình tính lúc đọc từ các đánh giá `da_duyet`, không lưu sẵn. "Đã mua hàng" tính lúc đọc qua `khach_hang.tai_khoan_id` → `don_hang`.

### 6. Một trang web chung, không có `don_vi_id`

Bài viết, chuyên mục, bình luận, đánh giá dùng chung toàn doanh nghiệp như danh mục sản phẩm, nên không có cột đơn vị và không lọc theo phạm vi đơn vị. Văn phòng quản lý.

### 7. Bảng ánh xạ tên ngắn cho quan hệ đa hình

`seo.model_type` và `media.model_type` lưu tên loại bản ghi. Khi viết lớp dữ liệu, khai báo trong `Relation::enforceMorphMap` các tên ngắn `san_pham`, `nhom_hang`, `bai_viet`, `chuyen_muc` (cho `seo`) và `anh` (cho `media`) (cùng chỗ với các tên của `bien_dong_kho` đã ghi trong `docs/co-so-du-lieu.md`), để đổi tên lớp sau này không làm hỏng dữ liệu đã lưu.

### 8. Kho ảnh riêng, tệp vẫn do thư viện có sẵn giữ

Chủ doanh nghiệp muốn kho ảnh như Media Library của WordPress: tải lên một lần, chọn lại được ở mọi chỗ, xếp vào album. Bảng `media` của `spatie/laravel-medialibrary` không làm được việc này một mình: mỗi dòng `media` bắt buộc thuộc về đúng một bản ghi, nên một ảnh không gắn được cho nhiều sản phẩm.

- **`anh`** là một ảnh trong kho. Sản phẩm, biến thể, bài viết trỏ vào `anh` bằng khóa ngoại, nên cơ sở dữ liệu biết ảnh nào đang dùng ở đâu.
- **Tệp thật** vẫn lưu qua `spatie/laravel-medialibrary`: mỗi dòng `anh` có đúng một dòng `media` (bộ sưu tập `tep`), thư viện lo đặt tên tệp, ổ lưu, ảnh thu nhỏ. Tên tệp, kiểu tệp, dung lượng đọc từ `media`, không lặp lại ở `anh`.
- **`album_anh`** chỉ để sắp xếp trong trang quản trị, mỗi ảnh tối đa một album (cột `anh.album_anh_id`). Xóa album thì ảnh về "chưa xếp album" (`nullOnDelete`), không mất ảnh.
- **Ảnh đang dùng thì không xóa được** (khóa ngoại chặn xóa): khác WordPress (cho xóa và để trang hỏng ảnh), để trang web không mất ảnh. Giao diện sau này hiện ảnh đang dùng ở đâu.
- **Ảnh chèn trong nội dung bài viết** chỉ là đường dẫn trong văn bản, không có khóa ngoại, nên không được bảo vệ khỏi xóa.
- Bộ ảnh sản phẩm có cột `thu_tu`; ảnh đại diện là cột riêng `anh_dai_dien_id`, không bắt buộc nằm trong bộ ảnh (như WooCommerce).

*Phương án khác:* để album làm chủ các dòng `media` và trỏ khóa ngoại thẳng vào `media.id`. Bỏ, vì ảnh chưa xếp album không có chủ, xóa album thì thư viện xóa luôn tệp, và cấu trúc dữ liệu của mình phụ thuộc bảng nội bộ của thư viện.

### 9. Những gì cố ý bỏ khỏi bản đầu

Rà lại theo nguyên tắc chỉ làm phần đã yêu cầu: bỏ thẻ (chủ doanh nghiệp chọn bỏ, chuyên mục đủ để nhóm bài), cờ nổi bật và ghim, mô tả ngắn và tóm tắt (trang web cắt từ nội dung), cờ tắt bình luận từng bài, trả lời lồng nhau. Thêm lại sau đều là cột có mặc định hoặc bảng mới, theo mục 3 của `docs/co-so-du-lieu.md`, không phải sửa cột ở đây.

## Danh sách bảng và cột

**Ký hiệu** như thay đổi `thiet-ke-co-so-du-lieu`: `?` cho phép trống; `= x` giá trị mặc định; `[n]` độ dài chuỗi; **tg** là `created_at`, `updated_at`.

**Tệp `2026_12_22_130000_tao_bang_noi_dung_trang_web.php`**

Thêm cột vào bảng có sẵn (đều cho phép trống hoặc có mặc định):

| Bảng | Cột thêm | Khóa, chỉ mục |
|---|---|---|
| `san_pham` | `trang_thai` `[20]` `= 'ban_nhap'`, `dang_luc?` (thời điểm), `anh_dai_dien_id?` | chỉ mục (`trang_thai`, `dang_luc`); `anh_dai_dien_id` → `anh`, chặn xóa |
| `nhom_hang` | `duong_dan?` | `duong_dan` không trùng |
| `bien_the` | `anh_id?` | `anh_id` → `anh`, chặn xóa |

Bảng mới (theo thứ tự tạo; `album_anh`, `anh` tạo trước khi thêm cột trỏ vào chúng):

| Bảng | Cột | Khóa, chỉ mục |
|---|---|---|
| `album_anh` | `id`, `ten`, tg | |
| `anh` | `id`, `album_anh_id?`, `van_ban_thay_the?`, tg | `album_anh_id` → `album_anh`, để trống khi xóa album |
| `san_pham_anh` | `san_pham_id`, `anh_id`, `thu_tu` (số nguyên dương nhỏ, `= 0`) | khóa chính (`san_pham_id`, `anh_id`); `san_pham_id` xóa theo sản phẩm; `anh_id` chặn xóa; chỉ mục `anh_id` |
| `chuyen_muc` | `id`, `chuyen_muc_cha_id?`, `ten`, `duong_dan`, tg | `duong_dan` không trùng; `chuyen_muc_cha_id` → `chuyen_muc`, chặn xóa |
| `bai_viet` | `id`, `loai` `[20]` `= 'bai_viet'`, `nguoi_viet_id`, `tieu_de`, `duong_dan`, `noi_dung?` (văn bản rất dài), `anh_dai_dien_id?`, `trang_thai` `[20]` `= 'ban_nhap'`, `dang_luc?`, tg, `deleted_at?` | `duong_dan` không trùng; `nguoi_viet_id` → `users`, chặn xóa; `anh_dai_dien_id` → `anh`, chặn xóa; chỉ mục (`loai`, `trang_thai`, `dang_luc`) |
| `bai_viet_chuyen_muc` | `bai_viet_id`, `chuyen_muc_id` | khóa chính (`bai_viet_id`, `chuyen_muc_id`); `bai_viet_id` xóa theo bài viết; `chuyen_muc_id` chặn xóa; chỉ mục `chuyen_muc_id` |
| `binh_luan` | `id`, `bai_viet_id`, `tai_khoan_id?`, `ho_ten` `[100]`, `email?`, `noi_dung` (văn bản), `trang_thai` `[20]` `= 'cho_duyet'`, `tra_loi?` (văn bản), `tra_loi_luc?`, tg | `bai_viet_id` xóa theo bài viết; `tai_khoan_id` → `users`, để trống khi xóa; chỉ mục (`bai_viet_id`, `trang_thai`) |
| `danh_gia` | `id`, `san_pham_id`, `tai_khoan_id?`, `ho_ten` `[100]`, `email?`, `so_sao` (số nguyên dương rất nhỏ), `noi_dung?` (văn bản), `trang_thai` `[20]` `= 'cho_duyet'`, `tra_loi?` (văn bản), `tra_loi_luc?`, tg | `san_pham_id` xóa theo sản phẩm; `tai_khoan_id` → `users`, để trống khi xóa; chỉ mục (`san_pham_id`, `trang_thai`) |

Bảng nối không có cột `id` và thời điểm tạo, sửa; tên theo thứ tự chữ cái của hai bảng, đúng tên Laravel tự đoán.

**Ngoại lệ mới của quy tắc "khóa ngoại mặc định chặn xóa":** `bai_viet_chuyen_muc`, `binh_luan`, `danh_gia`, `san_pham_anh` bị xóa theo bài viết hoặc sản phẩm (`cascadeOnDelete`); `binh_luan.tai_khoan_id`, `danh_gia.tai_khoan_id` để trống khi tài khoản bị xóa, `anh.album_anh_id` để trống khi album bị xóa (`nullOnDelete`). Mọi khóa ngoại trỏ vào `anh` đều chặn xóa. Chuyên mục vẫn chặn xóa khi còn bài, giống nhóm hàng còn sản phẩm; giao diện sau này cho chuyển bài sang chuyên mục khác trước khi xóa.

`so_sao` từ 1 đến 5 kiểm tra ở nghiệp vụ, không dùng ràng buộc `CHECK` (cùng lý do của thay đổi `thiet-ke-co-so-du-lieu`). Quy tắc "trang tĩnh không có chuyên mục, bình luận" cũng kiểm tra ở nghiệp vụ.

Tên chỉ mục dài nhất do Laravel đặt là `bai_viet_loai_trang_thai_dang_luc_index` (39 ký tự), dưới giới hạn 64 của MariaDB.

## Luồng dữ liệu (cho các giai đoạn sau)

- **Chọn ảnh:** hộp chọn ảnh mở kho (lọc theo album) → chọn ảnh có sẵn, hoặc tải ảnh mới: tạo dòng `anh` và tệp vào `media` trong cùng một giao dịch cơ sở dữ liệu → trả về `anh.id` để gắn vào `anh_dai_dien_id`, `bien_the.anh_id` hoặc `san_pham_anh`.
- **Soạn và đăng:** biểu mẫu quản trị → lưu `bai_viet` hoặc `san_pham` với `trang_thai`, `dang_luc`; SEO vào `seo`; chuyên mục vào bảng nối; mọi thao tác ghi nhiều bảng của một lần lưu nằm trong một giao dịch cơ sở dữ liệu.
- **Trang web đọc:** điều kiện "đang hiện" ở mục 2, sắp `dang_luc` mới nhất; chỉ mục (`loai`, `trang_thai`, `dang_luc`) và (`trang_thai`, `dang_luc`) phục vụ các truy vấn này.
- **Bình luận, đánh giá:** biểu mẫu trang web (có honeypot) → dòng `cho_duyet` → văn phòng duyệt thành `da_duyet` hoặc `thu_rac` → trang web chỉ đọc `da_duyet`.

## Dữ liệu hiện có, quay lui và rủi ro

- Chưa có dữ liệu thật. Nếu máy phát triển đã có sản phẩm, các sản phẩm đó nhận `trang_thai = 'ban_nhap'`, `dang_luc` trống: không hiện trên trang web cho tới khi đăng. Không cần bổ sung dữ liệu cũ.
- `down()` xóa bảng mới trỏ vào `anh` (`bai_viet` và các bảng phụ thuộc, `san_pham_anh`), gỡ khóa ngoại, chỉ mục rồi cột đã thêm ở `san_pham`, `nhom_hang`, `bien_the`, sau cùng xóa `anh`, `album_anh`. Sau khi có dữ liệu thật thì không quay lui, viết tệp sửa mới.
- Trên máy chủ: `php artisan backup:run` trước `php artisan migrate --force`.
- **Rủi ro:** bài trong thùng rác giữ đường dẫn nên bài mới không dùng lại được đường dẫn đó; công cụ tạo đường dẫn phải xét cả bài đã xóa mềm. Lựa chọn có chủ ý để đường dẫn cũ không bị chiếm khi khôi phục bài.
- **Rủi ro:** ảnh chèn trong nội dung bài viết không có khóa ngoại; xóa ảnh khỏi kho có thể làm bài viết hỏng ảnh. Giai đoạn làm kho ảnh nên tìm đường dẫn ảnh trong `bai_viet.noi_dung` trước khi cho xóa.
- **Rủi ro:** ảnh thu nhỏ tạo qua hàng đợi (`queue_conversions_by_default` đang bật); máy chủ phải có tiến trình chạy hàng đợi, nếu không chỉ có ảnh gốc.
- **Rủi ro:** thêm cột có khóa ngoại vào bảng có sẵn (`san_pham`, `bien_the`) trên SQLite cần Laravel dựng lại bảng; kiểm thử trên SQLite sẽ cho biết ngay nếu không chạy được.
- **Rủi ro:** khách vãng lai gửi được nên `email` là dữ liệu cá nhân của người không có tài khoản; chỉ hiện cho nhân viên duyệt, không hiện trên trang web.

## Phê duyệt

| | |
|---|---|
| **Người duyệt** | Chủ doanh nghiệp (người yêu cầu) |
| **Câu trả lời đã có (22/12/2026)** | Một bài nhiều chuyên mục; có cả bình luận bài viết và đánh giá sản phẩm; trang tĩnh chung bảng bài viết; một trang web chung; bỏ thẻ; cho khách vãng lai bình luận và đánh giá; kho ảnh riêng như Media Library của WordPress, album chỉ để sắp xếp, mỗi ảnh tối đa một album; có ảnh riêng cho biến thể |
| **Nội dung trình duyệt** | `proposal.md`, `specs/` (2 tệp), `design.md`, `tasks.md` của thay đổi `noi-dung-trang-web`, bản ngày 22/12/2026 có kho ảnh (8 bảng mới, 5 cột mới) |
| **Trạng thái** | Đã duyệt ngày 22/12/2026 |
| **Tham chiếu xác nhận** | Chủ doanh nghiệp trả lời "Duyệt, bắt đầu viết" trong cuộc trao đổi, sau khi xem bản có kho ảnh |

## Kết quả kiểm tra (22/12/2026)

| Lệnh | Kết quả |
|---|---|
| `php artisan migrate` (MariaDB 11.8, PHP 8.5 của Herd) | Tạo đủ 8 bảng mới và 5 cột mới; `php artisan db:table bai_viet` hiện đúng cột, chỉ mục `bai_viet_loai_trang_thai_dang_luc_index`, khóa ngoại tới `users` và `anh` đều chặn xóa |
| `php artisan migrate:rollback --step=1` rồi `php artisan migrate` (MariaDB) | Quay lui gỡ hết bảng mới và cột mới của `san_pham`, `nhom_hang`, `bien_the`; chạy lại thành công |
| `php artisan migrate:fresh --seed` (MariaDB) | Thành công, dữ liệu mẫu tạo lại đủ 8 tài khoản và 11 đơn vị (trước đó cơ sở dữ liệu trên máy chỉ có đúng dữ liệu mẫu) |
| `php artisan test --filter=DatabaseSchemaTest` (SQLite) | 26 kiểm thử đạt (11 kiểm thử mới), 52 khẳng định; thêm cột có khóa ngoại vào `san_pham`, `bien_the` chạy được trên SQLite |
| `composer ci:check` | Pint đạt; PHPStan dừng vì giới hạn bộ nhớ 128 MB của PHP trên máy, không phải lỗi mã |
| `vendor/bin/phpstan analyse --memory-limit=1G` | 0 lỗi |
| `php artisan test` (toàn bộ, SQLite) | 88 kiểm thử đạt, 255 khẳng định |
| Hiển thị 2 sơ đồ Mermaid đã sửa trong `docs/co-so-du-lieu.md` (4.2, 4.6) | Chưa kiểm tra: bước vẽ thử bằng trình duyệt bị chặn trong phiên này |
| Rà soát | Tự rà soát: đối chiếu bảng, cột, khóa ngoại, chỉ mục trong tệp thay đổi với mục "Danh sách bảng và cột". Chưa có người khác rà soát. |
