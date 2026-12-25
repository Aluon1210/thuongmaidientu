# Soạn bài viết và SEO

Vào **Nội dung → Bài viết** tại `/admin/bai-viet`, chọn thêm mới hoặc sửa bài. Người được cấp quyền tạo/sửa thao tác tại đơn vị gốc; quyền và ngữ cảnh đơn vị được kiểm tra lại ở máy chủ.

## Soạn trực quan

- Nhập tiêu đề; đường dẫn tự tạo khi đang trống và có thể sửa. Đường dẫn đang dùng hoặc từng thuộc bài khác đều không được lấy lại.
- Gõ tiếng Việt trực tiếp trong vùng nội dung. Bôi chọn chữ rồi dùng thanh công cụ để in đậm, nghiêng, gạch chân/gạch ngang, đổi màu, tô nền, chèn liên kết. Có tiêu đề cấp 2–3, danh sách, trích dẫn, bảng và căn lề. Tiêu đề chính của trang được lấy từ tên bài.
- Đưa chuột lên một khối để thấy tay nắm **⠿**. Kéo đến vạch chỉ vị trí rồi thả để đổi thứ tự đoạn, tiêu đề, danh sách hoặc ảnh đứng riêng. Kéo ra ngoài hoặc nhấn `Escape` để hủy.
- Nút **↑/↓** và `Alt + ↑/↓` chuyển khối bằng bàn phím; điện thoại dùng các nút tương ứng. Hoàn tác/làm lại hỗ trợ cả định dạng lẫn di chuyển khối.
- **Chèn ảnh từ kho** chèn tại con trỏ. Nếu đang ở trong danh sách/trích dẫn, ảnh thành một khối riêng ngay sau khối đó. Mô tả để trống lấy từ kho ảnh. Kéo góc ảnh để thay kích thước và giữ tỷ lệ. Không dán ảnh ngoài kho hoặc kéo tệp trực tiếp vào bộ soạn.
- Thanh công cụ bám khi cuộn. Nội dung, tay nắm và thao tác định dạng được xử lý trong trình duyệt; gõ chữ không gửi yêu cầu máy chủ cho mỗi phím.

## Mô tả chi tiết sản phẩm

Vào **Hàng hóa → Sản phẩm**, thêm hoặc sửa sản phẩm và nhập **Mô tả chi tiết**. Ô này dùng cùng trình soạn bài viết ở trên: định dạng chữ, màu, tô nền, sắp xếp khối và chèn ảnh từ kho có thể thay kích thước. Nội dung được lưu cùng sản phẩm và hiện trong phần **Mô tả** bên dưới thông tin sản phẩm trên trang bán hàng; nội dung dài có **Xem thêm / Thu gọn**.

Mỗi sản phẩm có một phần mô tả chi tiết. Mô tả văn bản cũ vẫn giữ chữ và xuống dòng khi mở lại. Giới hạn hiện tại là 10.000 ký tự và 65.535 byte HTML; vượt giới hạn thì biểu mẫu báo lỗi để rút gọn trước khi lưu. Quyền tạo/sửa và trạng thái đăng theo sản phẩm.

## Lưu và xuất bản

Hộp **Đăng** có Lưu nháp, Lưu chờ duyệt, Đăng/Hẹn giờ đăng và Cập nhật đối với bài đã đăng. Thời gian nhập là giờ Việt Nam. Để trống giờ khi đăng thì đăng ngay. Tin hẹn giờ tự xuất hiện khi đến thời điểm, không cần tác vụ định kỳ.

Lưu nháp trên bài đã đăng sẽ gỡ bài khỏi trang công khai. Xóa bài đưa vào thùng rác, khôi phục được; ảnh đang được chèn và địa chỉ bài vẫn được giữ.

**Xem trước bản đã lưu** chỉ hiển thị nội dung lần lưu gần nhất. Có thay đổi chưa lưu sẽ được nhắc trước khi mở. Xem trước cần đăng nhập và quyền sửa, không công khai bản nháp, không vào sơ đồ trang và có chỉ dẫn không lập chỉ mục, không lưu đệm dùng chung. Trang tĩnh tiếp tục soạn/lưu được, chưa có đường dẫn công khai trong mô-đun tin tức.

## SEO

Hộp SEO cho nhập tiêu đề và mô tả riêng, kèm bản minh họa. Bỏ trống từng trường thì hệ thống lấy từ tiêu đề hoặc văn bản trong bài. Tên trang được nối tự động một lần, ảnh chia sẻ lấy ảnh đại diện. Bản minh họa và gợi ý độ dài không bảo đảm Google hiển thị y hệt hoặc bảo đảm thứ hạng.

Tin công khai có đúng một tiêu đề trang, mô tả, địa chỉ chuẩn theo `APP_URL`; kèm dữ liệu `Article` và `BreadcrumbList` với tên tác giả, ngày đăng/cập nhật và ảnh thật. Tên tác giả được hiển thị, email và thông tin nhân viên khác không hiển thị.

Đổi đường dẫn giữ các địa chỉ cũ và chuyển hướng `301` một bước đến hiện hành khi bài đang công khai. Nháp, chờ duyệt, hẹn giờ chưa đến, thùng rác và trang tĩnh không trả nội dung qua địa chỉ cũ. Chức năng chỉ giữ lịch sử từ lúc nâng cấp; không phục dựng được địa chỉ từng đổi trước đó. Sơ đồ trang chỉ dùng địa chỉ hiện hành.

## Dữ liệu và bảo trì

Nội dung tiếp tục lưu dạng HTML trong `bai_viet.noi_dung`; bài cũ không cần đổi định dạng. HTML và kiểu dáng được lọc khi hiển thị: giữ định dạng chữ, căn lề và kích thước ảnh an toàn; loại mã chạy và kiểu dáng có thể che giao diện hoặc tải dữ liệu ngoài.

Hai trang tạo/sửa cùng gọi `App\Modules\NoiDung\Actions\LuuBaiViet`: bài, chuyên mục, SEO và sổ địa chỉ được ghi trong một giao dịch. Luồng nhập bài bổ sung cần dùng chung nghiệp vụ này. Không sửa mã thư viện trong `vendor`; phần kéo thả nằm trong `resources/js/filament/keo-tha-khoi.js` qua `KeoThaKhoi` và dùng chung ProseMirror của Filament.

Sau khi sửa tài nguyên bộ soạn chạy `npm run build`. Trước khi đưa bản nâng cấp lên máy chủ, tạm dừng ghi bài, chạy `php artisan migrate`, kiểm tra sổ địa chỉ rồi mới phục vụ bằng mã mới. Khi quay lui mã, giữ bảng `duong_dan_bai_viet` để bảo toàn lịch sử; mã cũ không phục vụ chuyển hướng. Sao lưu sổ địa chỉ trước khi quay lui tệp thay đổi cơ sở dữ liệu vì thao tác này xóa bảng lịch sử.

Kiểm thử chuyên biệt: `BaiVietWordpressTest`, `BaiVietCungLucTest` (MariaDB). Kết hợp các nhóm bài viết, chuyên mục, tin tức, SEO, phạm vi đơn vị và mô tả sản phẩm. Kiểm thử trình duyệt kéo thả/định dạng cần chạy cùng kiểm thử máy chủ; chỉ kiểm tra PHP không chứng minh được trải nghiệm bộ soạn.
