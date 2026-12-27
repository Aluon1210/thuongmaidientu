# Đổi ngôn ngữ và dịch tự động không có phí dịch vụ

## Why

Khách hàng và nhân viên cần đọc cả giao diện lẫn nội dung bằng ngôn ngữ quen thuộc, trong khi hệ thống hiện hiển thị chủ yếu bằng tiếng Việt. Người yêu cầu đã xác nhận áp dụng cho cả trang web và trang quản trị, bộ chọn theo ảnh đã gửi, tiếng Việt mặc định và yêu cầu miễn phí hoàn toàn.

## What Changes

- Thêm bộ chọn ngôn ngữ dùng chung, theo `tham-khao/giao-dien-mau/bo-chon-ngon-ngu.html`: tên bản địa, mã ngắn, danh sách cuộn, dấu tích và nền xanh cho lựa chọn hiện tại; nhớ lựa chọn trên cùng trình duyệt.
- Chữ giao diện (điều hướng, nhãn, nút, thông báo) dùng bảng dịch soạn sẵn cho 14 ngôn ngữ, Claude soạn và chủ duyệt; chữ ngắn chưa có trong bảng giữ tiếng Việt. Nội dung dài (mô tả sản phẩm, bài viết) dùng dịch tự động. Tiếp tục dịch sau các cập nhật Livewire/Filament.
- Tích hợp `LibreTranslate` tự vận hành bên cạnh các dịch vụ Docker hiện có. Không dùng tài khoản trả phí, hạn mức dùng thử hay dịch vụ tự chuyển sang tính tiền. Phần mềm không có phí dịch vụ dịch; vẫn tiêu thụ tài nguyên và chi phí vận hành máy chủ sẵn có.
- Dự kiến mở 15 ngôn ngữ gồm tiếng Việt, Anh, Pháp, Indonesia, Séc, Đức, Tây Ban Nha, Ý, Hà Lan, Bồ Đào Nha, Thái, Nhật, Hàn, Trung giản thể và Trung phồn thể. Chỉ bật lựa chọn đã xác nhận có mô hình dịch trên dịch vụ đang chạy; không giả định có bản dịch riêng cho các vùng dùng cùng một ngôn ngữ.
- Giữ bản gốc và dịch ở lớp hiển thị; mã hàng, số tiền, số lượng, thông tin định danh và giá trị đang nhập không bị thay đổi. Có trạng thái đang dịch, dịch một phần, dịch lỗi, thử lại và quay về tiếng Việt.
- Dùng bộ nhớ đệm, giới hạn kích thước và tần suất yêu cầu để hạn chế tải máy chủ. Dịch lỗi không chặn mua hàng hoặc thao tác quản trị.

## Năng lực

### Năng lực mới

- `ngon-ngu-hien-thi`: lựa chọn ngôn ngữ và dịch tự động nội dung hiển thị, bao gồm khả năng dùng bàn phím, dữ liệu động, lỗi dịch và giới hạn dịch vụ tự vận hành.

### Năng lực hiện có cần sửa

Không sửa yêu cầu nghiệp vụ hiện có. Đã xem danh mục đặc tả và `noi-dung-trang-web`: thay đổi này bổ sung cách hiển thị, không thay đổi trạng thái đăng, quyền đọc, đường dẫn hay cách lưu nội dung gốc.

## Tác nhân và tiêu chí nghiệm thu

Khách vãng lai, khách đã đăng nhập và nhân viên vào từ đầu trang bán hàng, trang tài khoản, trang xác thực hoặc thanh trên trang quản trị. Họ chọn một ngôn ngữ, xem nội dung dịch, tiếp tục lọc hàng hoặc mở biểu mẫu mà không mất giỏ hàng, dữ liệu nhập hay đơn vị đang làm.

1. Trình duyệt chưa chọn ngôn ngữ hiển thị tiếng Việt và không gửi yêu cầu dịch.
2. Chọn tiếng Anh hoặc Pháp thay đổi cả nhãn và một nội dung từ cơ sở dữ liệu; tải lại và chuyển giữa trang web với trang quản trị vẫn nhớ lựa chọn.
3. Lọc hàng, phân trang, mở hộp thoại, nhận thông báo và đổi đơn vị vẫn hoạt động; chữ mới tiếp tục được dịch.
4. Điền biểu mẫu rồi đổi ngôn ngữ không làm thay đổi giá trị gửi lên máy chủ; chọn lại tiếng Việt khôi phục chữ gốc của nội dung hiện hành.
5. Tắt dịch vụ dịch vẫn dùng được ứng dụng, có thông báo và thao tác thử lại; không tự gọi dịch vụ thu phí.
6. Bộ chọn dùng được bằng bàn phím, ở màn hình hẹp và rộng. Các trình duyệt chỉ cần chạy được giao diện ứng dụng hiện tại, không phải có bộ dịch tích hợp riêng.

## Phạm vi tác động

- `app/Modules/Nen`: phần xử lý dịch và bộ điều khiển mỏng dùng chung.
- `routes/web.php`, cấu hình dịch, các bố cục Blade, `AdminPanelProvider`, tài nguyên JavaScript/CSS và `vite.config.js`.
- Đường dẫn mới nhận các đoạn chữ cần dịch; không nhận mã bản ghi để đọc nội dung nghiệp vụ thay người dùng.
- `docker-compose.yml` hoặc tệp dịch vụ bổ sung, `.env.example`, tài liệu khởi chạy và hợp đồng giao diện lập trình.
- Không cần bảng mới hoặc thay đổi dữ liệu nghiệp vụ; dùng bộ nhớ đệm hiện có.
- Kiểm thử mới cho yêu cầu dịch và kiểm thử trình duyệt; hồi quy cửa hàng, xác thực, trang quản trị và quyền theo đơn vị.

Không bao gồm dịch chữ trong ảnh, tệp tải xuống, âm thanh, nội dung đang soạn, tạo đường dẫn theo ngôn ngữ hoặc lập chỉ mục tìm kiếm đa ngôn ngữ.

## Điều kiện trước triển khai

Phương án tự vận hành đã được người dùng phê duyệt ngày 26/12/2026 bằng lời nhắn “thực hiên cho tôi”; tham chiếu ở `design.md`. Khi khảo sát, máy phát triển có lệnh Docker nhưng `docker version` không kết nối được dịch vụ Docker; chưa cài mô hình, đo tốc độ, đo bộ nhớ hoặc kiểm chứng chất lượng dịch. Nếu máy chủ không đủ tài nguyên, cần trình lại phương án; không tự thuê thêm máy hay thay bằng dịch vụ trả phí.

Ngày 27/12/2026, đo dịch thật cho thấy LibreTranslate và NLLB-200 600M đều dịch sai nhiều nhãn ngắn (số đo ở `kiem-chung.md`). Người yêu cầu chọn kết hợp bảng dịch soạn sẵn cho chữ giao diện với dịch tự động cho nội dung dài; quyết định ghi ở mục 5 của `design.md`.
