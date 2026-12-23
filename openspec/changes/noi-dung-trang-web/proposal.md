# Đề xuất

## Why

Trang web (giai đoạn 5) cần hai loại nội dung: trang sản phẩm và tin tức. Chủ doanh nghiệp muốn quản lý cả hai theo cách WordPress làm: soạn bản nháp, gửi duyệt, đăng ngay hoặc hẹn giờ đăng, ảnh đại diện, chuyên mục, thông tin SEO, thùng rác, bình luận và đánh giá có duyệt. Bảng `san_pham` hiện chỉ có dữ liệu bán hàng và chưa có bảng nào cho bài viết. Cần chốt và tạo cấu trúc dữ liệu trước, như đã làm với giai đoạn 2–5, để các màn hình sau không phải sửa bảng qua lại.

## What Changes

- **Sản phẩm đăng lên trang web như bài đăng WordPress:** thêm vào `san_pham` trạng thái đăng (`ban_nhap`, `cho_duyet`, `da_dang`) và thời điểm đăng (đặt ở tương lai là hẹn giờ). Cờ `dang_hoat_dong` giữ nguyên nghĩa "còn kinh doanh" ở cả quầy và trang web.
- **Nhóm hàng có đường dẫn** để làm trang danh mục trên trang web.
- **Bảng bài viết** dùng chung cho tin tức và trang tĩnh (Giới thiệu, Liên hệ, Chính sách đổi trả…), phân biệt bằng loại. Có tiêu đề, đường dẫn, nội dung, người viết, trạng thái, thời điểm đăng và thùng rác.
- **Chuyên mục tin tức** phân cấp; một bài thuộc nhiều chuyên mục.
- **Bình luận dưới bài viết** và **đánh giá sản phẩm** (1–5 sao), đều phải duyệt trước khi hiện, cửa hàng trả lời được. Khách có tài khoản hoặc khách vãng lai (họ tên, email) đều gửi được.
- **Kho ảnh dùng chung như Media Library của WordPress:** ảnh tải lên được lưu vào kho; khi gắn ảnh cho sản phẩm, biến thể hoặc bài viết thì chọn ảnh có sẵn trong kho hoặc tải ảnh mới. Ảnh xếp vào album để dễ tìm, mỗi ảnh tối đa một album. Sản phẩm có ảnh đại diện và bộ ảnh có thứ tự, mỗi biến thể có một ảnh riêng, bài viết có ảnh đại diện.
- **Dùng lại, không thêm cột:** tệp ảnh và ảnh thu nhỏ qua bảng `media`; tiêu đề, mô tả, ảnh chia sẻ cho SEO qua bảng `seo`; lịch sử sửa (như "bản sửa đổi" của WordPress) qua `activity_log`.
- Một tệp thay đổi cơ sở dữ liệu mới: 8 bảng mới, 5 cột mới trên bảng có sẵn. Chỉ thêm; không đổi, không bỏ cột nào.

**Tác nhân:** chủ doanh nghiệp duyệt thiết kế. Người dùng sau này: văn phòng (soạn và đăng sản phẩm, bài viết, duyệt bình luận và đánh giá), khách trên trang web (đọc, bình luận, đánh giá).

**Phạm vi:** tệp thay đổi cơ sở dữ liệu, kiểm thử ràng buộc dữ liệu, đặc tả và tài liệu cơ sở dữ liệu. Chưa có lớp dữ liệu, trang quản trị Filament, quy tắc phân quyền hay giao diện trang web.

**Ngoài phạm vi (thêm sau bằng cột hoặc bảng mới, không sửa bảng ở đây):** thẻ, sản phẩm nổi bật và bài ghim, mô tả ngắn và tóm tắt riêng (trang web cắt từ nội dung), tắt bình luận từng bài, bình luận trả lời lồng nhau, trang cha – trang con, menu trang web, album ảnh hiện trên trang web, bộ lọc thư rác tự động, đếm lượt xem, giá khuyến mãi, trang web riêng cho từng chuỗi.

**Tiêu chí nghiệm thu:**

1. `php artisan migrate` chạy thành công trên MariaDB; `php artisan migrate:rollback --step=1` gỡ hết bảng mới và cột mới của `san_pham`, `nhom_hang`, `bien_the`, rồi chạy lại được.
2. Toàn bộ kiểm thử hiện có vẫn đạt trên SQLite.
3. Kiểm thử ràng buộc chứng minh cơ sở dữ liệu: từ chối đường dẫn trùng của bài viết (kể cả bài trong thùng rác), chuyên mục, nhóm hàng (nhiều nhóm hàng chưa có đường dẫn vẫn lưu được); từ chối gắn trùng chuyên mục; chặn xóa chuyên mục còn bài viết hoặc còn chuyên mục con; chặn xóa người dùng là người viết bài; xóa hẳn bài viết thì xóa luôn bình luận và liên kết chuyên mục; xóa sản phẩm thì xóa luôn đánh giá và bộ ảnh của sản phẩm (ảnh vẫn còn trong kho); xóa tài khoản thì bình luận và đánh giá vẫn còn; chặn xóa ảnh đang là ảnh đại diện, ảnh biến thể hoặc nằm trong bộ ảnh sản phẩm; từ chối gắn một ảnh hai lần vào bộ ảnh của cùng sản phẩm; xóa album thì ảnh vẫn còn trong kho, không thuộc album nào.
4. Bản ghi mới nhận đúng giá trị mặc định: sản phẩm và bài viết là `ban_nhap`, bài viết là loại `bai_viet`, bình luận và đánh giá là `cho_duyet`.
5. `docs/co-so-du-lieu.md` có sơ đồ và quy tắc của phần nội dung trang web.

## Năng lực

### Năng lực mới

- `noi-dung-trang-web`: bài viết và trang tĩnh, chuyên mục, trạng thái đăng và hẹn giờ, thùng rác, bình luận có duyệt, kho ảnh dùng chung và album.

### Năng lực sửa đổi

- `danh-muc-san-pham`: thêm trạng thái đăng trang web, thời điểm đăng, đường dẫn nhóm hàng, ảnh sản phẩm và biến thể chọn từ kho ảnh, đánh giá sản phẩm.
