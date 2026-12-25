# Bài viết kiểu WordPress và hỗ trợ SEO

## Why

Dự án đã có bài viết, chuyên mục, hẹn giờ, thùng rác và trang tin nhưng chưa có hộp biên tập SEO cho bài viết, xem trước bản nháp và dữ liệu có cấu trúc của bài. Cần hoàn thiện luồng soạn đến xuất bản dựa trên kiến trúc và nghiệp vụ hiện hành, đồng thời giữ liên kết cũ khi đổi đường dẫn.

## What Changes

- Ưu tiên bộ soạn trực quan theo tiêu chí người yêu cầu bổ sung: kéo thả đổi thứ tự khối đoạn văn, tiêu đề, ảnh đứng riêng và danh sách; có tay nắm kéo, dấu vị trí thả, hoàn tác và làm lại. Đây là điều kiện bắt buộc để nghiệm thu, không chỉ là việc sắp hai cột biểu mẫu.
- Thanh định dạng gồm đậm, nghiêng, gạch chân, gạch ngang, tiêu đề cấp 2–3, danh sách, trích dẫn, liên kết, căn lề, màu chữ và tô nền. Gõ tiếng Việt có dấu, bôi chọn, dán văn bản và chèn ảnh không làm nhảy con trỏ hoặc mất chữ. Ảnh đổi kích thước giữ tỷ lệ và có văn bản thay thế.
- Tại `/admin/bai-viet`, bố trí màn hình soạn hai cột theo cách WordPress: tiêu đề, đường dẫn, nội dung và SEO ở cột chính; hộp Đăng, chuyên mục và ảnh đại diện ở cột phụ. Điện thoại xếp một cột.
- Có nút Lưu nháp, Lưu chờ duyệt, Đăng, Hẹn giờ đăng, Cập nhật; phản hồi đúng trạng thái đã lưu. Tái sử dụng khung soạn và kho ảnh hiện có.
- Thêm hộp SEO gồm tiêu đề, mô tả và bản xem trước kết quả tìm kiếm. Để trống thì lấy từ nội dung bài; ảnh chia sẻ lấy ảnh đại diện. Bài cũ tiếp tục hiển thị như trước.
- Cho người có quyền sửa xem trước tin tức đã lưu, kể cả bản nháp và bài hẹn giờ; đường dẫn xem trước cần đăng nhập, không được lập chỉ mục hay lưu đệm dùng chung.
- Trang tin công khai có thông tin tác giả, ngày đăng, ngày cập nhật, dữ liệu `Article` và `BreadcrumbList` khớp nội dung nhìn thấy; địa chỉ chuẩn lấy theo `APP_URL`.
- Khi đổi đường dẫn, lưu địa chỉ đã dùng và chuyển hướng `301` thẳng đến địa chỉ hiện hành nếu bài đang công khai. Giữ địa chỉ của bài trong thùng rác; chặn bài khác chiếm địa chỉ cũ.
- Tiếp tục dùng quy tắc quyền hiện tại và điều kiện bài đang hiện cho trang tin, trang chủ, sơ đồ trang. Không thay đổi hợp đồng SEO của sản phẩm.

## Các đặc tả liên quan

### Đặc tả mới

Không tạo nhóm nghiệp vụ mới; bổ sung vào hai nhóm hiện có.

### Đặc tả thay đổi

- `bai-viet-tin-tuc`: màn hình biên tập, thao tác lưu, xem trước được bảo vệ và giữ địa chỉ bài viết.
- `tim-thay-tren-cong-cu-tim-kiem`: SEO riêng của bài, bản xem trước kết quả tìm kiếm và dữ liệu có cấu trúc.

## Tác nhân và nghiệm thu

- Chủ doanh nghiệp và nhân viên được cấp quyền bài viết vào nhóm Nội dung → Bài viết. Việc ghi dữ liệu tuân theo quyền tại đơn vị gốc đang có.
- Khách đọc tin qua `/tin-tuc`, chuyên mục và liên kết từ trang chủ; máy tìm kiếm nhận nội dung đã xuất bản cùng địa chỉ chuẩn, không nhận bản nháp.
- Nghiệm thu ưu tiên: thực sự kéo thả đoạn, tiêu đề, ảnh đứng riêng và danh sách; bôi chọn định dạng; hoàn tác và làm lại; gõ tiếng Việt không nhảy con trỏ; lưu, mở lại và xem trang thật vẫn đúng thứ tự và định dạng. Không đánh dấu hoàn tất chỉ vì có thanh công cụ hoặc kiểm thử máy chủ đạt.
- Nghiệm thu bổ sung: lưu và mở lại giữ ảnh, chuyên mục, SEO; bỏ trống SEO vẫn có thông tin tự động; sai dữ liệu không ghi dở dang; người thiếu quyền không sửa hoặc xem trước được; bài hẹn giờ hiện đúng giờ Việt Nam; đổi đường dẫn hai lần vẫn chuyển hướng một bước; bản nháp, thùng rác và trang tĩnh không lộ qua địa chỉ công khai.
- Kiểm tra giao diện bằng bàn phím và ở chiều rộng 375, 1440 điểm ảnh; kiểm thử luồng bài viết, phân quyền và SEO dùng chung.

## Phạm vi tác động

- `BaiVietResource`, các trang tạo/sửa, `BaiViet`, phần nghiệp vụ lưu bài, `TinTuc`, `TinTucController`, `TheSeo`, giao diện bài và đường dẫn xem trước; thêm phần mở rộng bộ soạn cùng tài nguyên JavaScript/CSS đăng ký qua Filament và Vite.
- Dùng bảng `seo` sẵn có; thêm bảng `duong_dan_bai_viet` giữ địa chỉ hiện hành và địa chỉ cũ bằng chỉ mục không trùng, bổ sung địa chỉ hiện hành của mọi bài cũ.
- Không thêm thư viện. Giữ các sửa đổi đang có của chức năng sản phẩm và khung soạn dùng chung.
- Bình luận, thẻ gắn bài, tự lưu, phục hồi từng phiên bản nội dung và đưa trang tĩnh ra công khai thuộc thay đổi khác; hồ sơ này không tuyên bố hoàn tất các phần đó. Không cam kết thứ hạng tìm kiếm.
- Hồ sơ `nd-01-man-hinh-bai-viet` đang chờ nghiệm thu kho ảnh; không đánh dấu hoàn tất hoặc lưu trữ thay hồ sơ đó.

## Trạng thái

Đề xuất phiên bản 2, ngày 24/12/2026, đã bổ sung tiêu chí kéo thả và định dạng theo lời người yêu cầu: “làm sao để chức năng bài viết có thể kéo thả và định dạng được chữ mượt mà như wordpress thì tính là đã xong task”. Người yêu cầu đã xác nhận “phê duyêjt thiết kế” trước khi bắt đầu sửa mã. Kết quả triển khai và kiểm chứng được ghi trong `kiem-chung.md`.
