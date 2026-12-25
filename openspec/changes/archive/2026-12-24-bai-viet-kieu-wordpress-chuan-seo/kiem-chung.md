# Kết quả triển khai và kiểm chứng

Ngày 24/12/2026. Thiết kế phiên bản 2 được người yêu cầu duyệt bằng câu “phê duyêjt thiết kế” trước khi sửa mã.

## Phần đã hoàn thiện

- Bộ soạn bài theo khối có tay nắm kéo, vạch thả, chuyển lên/xuống và phím tắt, hoàn tác/làm lại; thanh định dạng bám khi cuộn và thanh nổi theo vùng chọn.
- Định dạng chữ, màu/tô nền, căn lề, tiêu đề, danh sách, trích dẫn, bảng, liên kết; ảnh từ kho có mô tả và thay kích thước giữ tỷ lệ. Không ghi tay nắm hoặc điều khiển vào nội dung bài.
- Biểu mẫu hai cột, chuyển một cột khi hẹp; lưu nháp/chờ duyệt/đăng/hẹn giờ/cập nhật, xem trước riêng tư và hộp chỉ đọc cho người chỉ có quyền xem.
- Nghiệp vụ chung `LuuBaiViet`, quan hệ SEO và sổ địa chỉ; ghi trong giao dịch, chống tranh chấp địa chỉ, giữ lịch sử sau khi nâng cấp và chuyển hướng một bước.
- SEO riêng hoặc tự lấy từ bài, địa chỉ chuẩn, ảnh chia sẻ theo ảnh đại diện, `Article` và `BreadcrumbList`; tên người viết, ngày đăng và ngày cập nhật trên trang.
- HTML và CSS được lọc khi hiển thị; giữ định dạng cho phép, loại mã chạy và kiểu dáng không thuộc danh sách an toàn.

## Kiểm tra bằng lệnh

| Lệnh/nhóm | Kết quả thực tế |
| --- | --- |
| Các nhóm `BaiVietManHinhTest`, `BaiVietTest`, `ChuyenMucTest`, `TinTucTest`, `TrangTinTucTest`, `TimKiemTest` | 28 kiểm thử đạt, 240 khẳng định |
| `composer ci:check` | Pint đạt, PHPStan đạt; 538 kiểm thử được thu thập: 518 đạt, 20 bỏ qua theo điều kiện môi trường; 3.750 khẳng định |
| `BaiVietWordpressTest` sau sửa cuối phần bản ghi giao diện | 13 kiểm thử đạt, 98 khẳng định: SEO, giao dịch quay lui, địa chỉ cũ, xem trước, ngữ cảnh đơn vị, dữ liệu chỉ đọc, thông báo/trạng thái ngay sau đăng và gỡ bài |
| `ThemSanPhamTest` sau thay đổi biểu mẫu dùng chung | 10 kiểm thử đạt trong lượt kiểm tra theo phạm vi; không đổi luồng sản phẩm |
| `BaiVietCungLucTest` trên MariaDB | 1 kiểm thử đạt, 7 khẳng định; hai tiến trình chỉ một tiến trình giữ địa chỉ chung, một tiến trình bị từ chối; không có SEO ghi dở dang |
| `npm run build` | Đạt, có đầu ra JavaScript xuất hàm mặc định và CSS riêng cho bộ soạn; không thêm thư viện |
| Pint, PHPStan, `git diff --check` sau rà soát cuối | Đạt; PHPStan không còn lỗi |
| `openspec validate --all --strict` trước lưu trữ | 47 hồ sơ/đặc tả đạt, không có lỗi |

Kiểm thử đồng thời chạy trong cơ sở dữ liệu riêng `khoinghiep_bai_viet_kiem_thu`, không dùng cơ sở dữ liệu phát triển. Các kiểm thử đồng thời khác của dự án vẫn giữ điều kiện bỏ qua khi chạy bộ chung bằng SQLite; không tuyên bố đã chạy chúng trên MariaDB trong thay đổi này.

Trong quá trình kiểm tra, sửa một điểm tương thích kiểu ngày ở tệp dữ liệu mẫu `TaiKhoanDuAnSeeder` đang có: dùng `setAttribute()` cho `email_verified_at` khi rỗng để chấp nhận ngày bất biến của cấu hình dự án; giữ nguyên hành vi tạo dữ liệu mẫu và các thay đổi có sẵn.

## Nghiệm thu trên trình duyệt

Dùng kỹ năng `ego-browser`, Chromium của môi trường phát triển tại `http://khoinghiep.test`. Chạy qua giao diện thật, không chỉ gọi hàm mô phỏng lưu bài.

| Thao tác | Kết quả |
| --- | --- |
| Tạo bài nháp rồi mở trang sửa | Tiêu đề tạo đường dẫn, nội dung được lưu và nạp lại đúng |
| Kéo đoạn cuối lên đầu | Thứ tự tài liệu thay đổi thật; lưu rồi mở lại giữ nguyên |
| Kéo ảnh trước tiêu đề; hoàn tác/làm lại | Ảnh di chuyển đúng một lần; hoàn tác chỉ trả lần di chuyển, làm lại khôi phục; không mất phần đã nhập trước đó |
| Kéo cả danh sách, kéo tiêu đề | Di chuyển nguyên khối, giữ các mục con; hoàn tác trả đúng thứ tự cũ |
| Nhấn `Escape` giữa lúc kéo | Thứ tự trước/sau giống nhau; không nhân đôi hoặc mất nội dung |
| Nút chuyển xuống và `Alt + ↑` | Chuyển xuống rồi chuyển lên giữ đúng khối và tiêu điểm; đã kiểm tra trên bố cục hẹp |
| Chèn ảnh từ kho và nhập mô tả riêng | Ảnh đứng riêng sau danh sách, không bị chèn vào một mục danh sách; mô tả giữ nguyên |
| Kéo góc ảnh | Ảnh 800×450 thu về khoảng 324×182; lưu/mở lại giữ kích thước và tỷ lệ |
| Bôi chọn chữ, bấm đậm/nghiêng/gạch chân/tô nền/màu đỏ/căn giữa/liên kết | Chỉ vùng chọn được định dạng; bản xem trước giữ định dạng, màu thực tế `oklch(0.577 0.245 27.325)` |
| Gõ liên tục và ghép dấu IME | Giữ đúng chuỗi “Đoạn thứ hai. Gõ tiếp giữa bài: Tiếng Việt mượt mà.”; không lặp chữ hoặc mất dấu; lượt gõ không có yêu cầu POST máy chủ |
| Dán nội dung dài nhiều đoạn và ảnh | Bài đạt 2.029 từ, sáu ảnh, 52 khối; nội dung, ảnh và bộ điều khiển tiếp tục hoạt động, chỉ có một bộ điều khiển |
| Dán ảnh ngoài kho hoặc địa chỉ ảnh lỗi | Không đưa ảnh ngoài vào bài, không có ngoại lệ JavaScript; hoàn tác trở về bài 2.029 từ/sáu ảnh |
| Lưu và mở xem trước từ nút trên trang | Bản xem trước có đúng 2.029 từ, sáu ảnh, định dạng, mô tả và tiêu đề SEO đã nhập; `200`, `X-Robots-Tag: noindex`, `Cache-Control: no-store, private` |
| Xuất bản bài thử | Địa chỉ công khai có `Article`, `BreadcrumbList`, địa chỉ chuẩn hiện hành; sơ đồ trang có bài |
| Đưa bài thử về nháp | Giao diện cập nhật trạng thái ngay, địa chỉ công khai trả `404` |
| Chiều rộng 1440 và 375 điểm ảnh | Bố cục hai/một cột đúng; ở 375, chiều rộng tài liệu bằng 375, không cuộn ngang; cả sáu ảnh nằm trong vùng nội dung |
| Chủ doanh nghiệp | Tạo, sửa, lưu, xem trước, đăng/gỡ bài được |
| Nhân viên được cấp quyền tại đơn vị gốc | Mở trang sửa và xem trước nhận `200` |
| Nhân viên chỉ có quyền xem | Mở hộp đọc bài được, giữ SEO, không có vùng nhập nội dung hoặc nút lưu; xem trước nháp bị `403` |
| Thu ngân không có quyền bài viết | Mở thẳng danh sách và đường dẫn xem trước đều bị `403` |

Đã phát hiện và sửa qua các lượt thử: Livewire loại tay nắm đặt ngoài vùng được bảo toàn; lịch sử gộp thao tác dán với lần kéo ngay sau đó; ảnh bị chèn vào mục danh sách; bản ghi Filament cũ làm thông báo/nút trạng thái sau lưu không khớp cơ sở dữ liệu.

## Dữ liệu thử và bằng chứng

- Bài #14 `thu-mo-dun-bai-viet-keo-tha`, tiêu đề “Thử mô-đun bài viết kéo thả”, được để **bản nháp** sau nghiệm thu. Có thể mở tại `/admin/bai-viet/14/edit` bằng tài khoản có quyền.
- Ảnh thử #12 “Ảnh thử bộ soạn bài viết” được tạo riêng, đang được bài thử dùng. Không sửa hoặc xóa các ảnh/bài thử của ND-01.
- Tài khoản và vai trò biên tập tạo tạm cho lượt thử quyền đã được dọn; phiên trình duyệt được trả về chủ doanh nghiệp.
- Ảnh chụp và các lượt thao tác tại `storage/app/bai-viet-kiem-thu/`: `bai-viet-1440.png`, `bai-viet-375.png`, `xem-truoc-375.png`, `bai-cong-khai-375.png`, cùng các tệp `round-*.mjs`. Đây là bằng chứng cục bộ, nằm ngoài phần lưu phiên bản của kho mã.

## Giới hạn đã công khai

- Ghép dấu được kiểm tra bằng chu trình IME của trình duyệt; không khẳng định đã thử mọi bộ gõ/phần cứng. Dán được thử bằng nội dung HTML mẫu nhiều đoạn mang cấu trúc `MsoNormal`, không khẳng định đã thử mọi phiên bản Word/Google Docs.
- Thử màn hình hẹp và điều khiển cảm ứng bằng giả lập trình duyệt; chưa thử thiết bị điện thoại vật lý.
- Thứ hạng tìm kiếm, bình luận, phục hồi từng phiên bản nội dung, tự lưu và trang tĩnh công khai nằm ngoài thiết kế này. Lưu đè nhiều người cùng sửa vẫn theo hành vi lần lưu sau cùng thắng.
- Địa chỉ ảnh chèn vẫn phụ thuộc tên miền như trước. Chuyển hướng chỉ giữ lịch sử địa chỉ từ lúc nâng cấp.
