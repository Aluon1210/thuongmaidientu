# Danh sách việc triển khai

Thiết kế phiên bản 2 đã được người yêu cầu phê duyệt trước khi sửa mã. Tiến độ dưới đây được đánh dấu theo bằng chứng ở `kiem-chung.md`. Kéo thả và định dạng chữ trên trình duyệt là điều kiện nghiệm thu bắt buộc theo yêu cầu người dùng.

## 1. Bộ soạn trực quan và dữ liệu nội dung

- [x] 1.1 Thêm phần mở rộng `KeoThaKhoi` cùng JavaScript/CSS qua hợp đồng Filament và Vite, dùng chung thực thể ProseMirror; xác minh xây dựng được tài nguyên, mở trang không có lỗi JavaScript, điều hướng qua lại không nhân đôi tay nắm hoặc bộ lắng nghe.
- [x] 1.2 Thực hiện kéo thả khối đoạn, tiêu đề, danh sách và đoạn chứa ảnh đứng riêng, có tay nắm, vạch vị trí thả, chuyển lên/xuống bằng bàn phím; kiểm thử trình duyệt di chuyển thật, thả ra ngoài, hủy, đầu/cuối bài, hoàn tác/làm lại không mất hay nhân đôi khối.
- [x] 1.3 Bật bộ định dạng, thanh công cụ nổi và bám khi cuộn riêng cho bài viết; xác minh bôi chọn, đậm/nghiêng/gạch chân/gạch ngang, h2/h3, màu/tô nền, liên kết, căn lề, danh sách và trích dẫn vẫn đúng sau khi gõ tiếp, lưu rồi mở lại; có kiểm thử hồi quy khung soạn sản phẩm.
- [x] 1.4 Hoàn thiện chèn ảnh vào vị trí con trỏ từ kho, văn bản thay thế và thay kích thước giữ tỷ lệ; xác minh trình duyệt sau khi lưu/mở lại, ảnh trên trang 375 điểm ảnh không tràn; bổ sung kiểm thử giữ thuộc tính ảnh và chặn xóa ảnh đang dùng.
- [x] 1.5 Xử lý đồng bộ nội dung, ghép dấu tiếng Việt và dán văn bản; thử khoảng 2.000 từ, sáu ảnh, nội dung mẫu từ Word/Google Docs, gõ có dấu liên tục và giữa đoạn; ghi kết quả không nhảy con trỏ/mất dấu, không gửi yêu cầu mỗi phím, không nhận ảnh ngoài kho.
- [x] 1.6 Đối chiếu HTML được lọc và kiểu dáng trang bài với định dạng bộ soạn; thêm kiểm thử giữ màu/căn lề/kích thước ảnh an toàn và loại mã độc; cập nhật hướng dẫn soạn/kéo thả trong `docs/khoi-chay-du-an.md` đúng hành vi đã chạy.

## 2. Dữ liệu, nghiệp vụ lưu và địa chỉ bài

- [x] 2.1 Thêm tệp thay đổi cơ sở dữ liệu tạo `duong_dan_bai_viet` với khóa ngoại, chỉ mục và đường dẫn không trùng; bổ sung địa chỉ hiện hành của bài cũ gồm thùng rác; kiểm thử nâng cấp từ dữ liệu cũ, ràng buộc và quay lui; cập nhật `docs/co-so-du-lieu.md` cùng cách phục hồi.
- [x] 2.2 Thêm quan hệ SEO và `LuuBaiViet`, kiểm quyền/dữ liệu, lưu bài/chuyên mục/SEO/địa chỉ trong một giao dịch, khóa bài khi sửa; kiểm thử thành công, xung đột địa chỉ hiện hành/cũ, dữ liệu sai và lỗi giữa giao dịch đều không ghi dở dang; SEO của bài cũ vẫn tự lấy từ nội dung.
- [x] 2.3 Kiểm tra tranh chấp địa chỉ bằng hai kết nối trên MariaDB, gồm hai bài cùng lấy một địa chỉ; ghi lệnh, kết quả một bên bị từ chối và không để lại dữ liệu phụ. Nếu chưa có MariaDB thì ghi rõ chưa xác minh, không đánh dấu mục này hoàn tất.

## 3. Biểu mẫu, nút lưu và xem trước

- [x] 3.1 Tách `BaiVietForm`, bố trí hai cột, hộp SEO minh họa và các nút lưu; nối hai trang tạo/sửa với `LuuBaiViet`, bỏ ghi quan hệ trùng; kiểm thử mở lại giữ dữ liệu, trùng đường dẫn, lỗi không đổi trạng thái, hẹn giờ Việt Nam, danh sách ảnh/chuyên mục rỗng và nút đang xử lý.
- [x] 3.2 Thêm đường dẫn xem trước có `auth`, `SetActiveOrgUnit` và quyền sửa; kiểm thử đăng nhập, thiếu quyền, đổi đơn vị, trang tĩnh, thùng rác, các chỉ dẫn `noindex`/`no-store`; xác minh nút xem trước chỉ dùng bản đã lưu và không công khai bài.
- [x] 3.3 Cập nhật `docs/nghiep-vu.md` mục 7.1 và `docs/api-contract.md` cho luồng lưu/xem trước; đối chiếu đường dẫn, quyền, dữ liệu vào, phản hồi thành công/lỗi với kiểm thử thực tế.

## 4. Trang tin và SEO

- [x] 4.1 Thêm cách đọc địa chỉ cũ trong `TinTuc` và chuyển hướng `301` trong bộ điều khiển; kiểm thử A→B→C, C→A, tên miền/tham số, chỉ dẫn không lưu đệm, đích nháp/hẹn giờ/thùng rác/trang tĩnh đều không lộ; sơ đồ và liên kết nội bộ chỉ dùng hiện hành.
- [x] 4.2 Dùng SEO riêng hoặc tự lấy theo từng trường trong `TheSeo`, hiển thị tác giả/ngày cập nhật và dựng `Article`/`BreadcrumbList`; kiểm thử dữ liệu hợp lệ có/không ảnh, mã chèn độc, một thẻ tiêu đề/địa chỉ chuẩn, không trùng dữ liệu có cấu trúc, ngày/tác giả khớp trang và SEO sản phẩm không đổi.
- [x] 4.3 Cập nhật hướng dẫn SEO và giới hạn chuyển hướng trong `docs/nghiep-vu.md`, `docs/khoi-chay-du-an.md`; đối chiếu ví dụ với bài thử và đầu ra trang thật, ghi rõ chỉ giữ lịch sử địa chỉ từ khi nâng cấp.

## 5. Nghiệm thu tổng thể

- [x] 5.1 Chạy các nhóm `BaiVietTest`, `BaiVietManHinhTest`, `ChuyenMucTest`, `TinTucTest`, `TrangTinTucTest`, `TimKiemTest`, `OrgScopeTest` cùng kiểm thử mới; sau đó chạy `composer ci:check`, `npm run build`; lưu kết quả thực tế, không dùng kết quả cũ thay thế.
- [x] 5.2 Nghiệm thu trình duyệt qua Nội dung → Bài viết ở 1440 và 375 điểm ảnh, bằng chuột/bàn phím/cảm ứng phù hợp, vai trò chủ và nhân viên có/không quyền; ghi bằng chứng kéo thả, định dạng, tiếng Việt, ảnh, lưu/mở lại/xem trước và xuất bản; chỉ thử xuất bản với bài được phép dùng làm dữ liệu thử.
- [x] 5.3 Rà soát kết quả theo hai đặc tả thay đổi, đối chiếu toàn bộ thay đổi với thiết kế, giữ nguyên sửa đổi chưa liên quan trong kho mã; ghi phần chưa kiểm chứng vào hồ sơ và chạy `openspec validate bai-viet-kieu-wordpress-chuan-seo --strict` cùng `openspec validate --all --strict`.

## Sau nghiệm thu

- Đồng bộ các đặc tả liên quan, xử lý ghi chép tài liệu cũ trong phạm vi đã thống nhất; chỉ lưu trữ hồ sơ này sau khi đủ bằng chứng và được nghiệm thu.
- Không lưu trữ hoặc đánh dấu thay các mục đang chờ của `nd-01-man-hinh-bai-viet`.
