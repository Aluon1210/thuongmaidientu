# Thiết kế màu giao diện Cherry

## Bối cảnh

Xem động cơ thay đổi trong `proposal.md` và hành vi cần giữ trong `specs/nhan-dien-mau-sac/spec.md`.

- Trang bán hàng dùng một bảng biến màu trong `resources/css/cua-hang.css`; màu cam hiện được dùng cho logo, nút chính, đường chỉ mục và đường lấy nét. Vì vậy không thể chỉ thay giá trị biến cam thành Cherry: việc đó sẽ biến nhiều vị trí thành điểm đỏ cùng lúc.
- Filament đang đặt màu `primary` toàn cục thành hổ phách trong `app/Providers/Filament/AdminPanelProvider.php`. Màu này có thể tác động đến nhiều nút, lựa chọn và thành phần thư viện.
- Flux và Tailwind dùng tông trung tính trong `resources/css/app.css`; một số thành phần riêng có màu khai báo trực tiếp, ví dụ thanh công cụ bài viết.
- Khách đi từ trang chủ đến danh mục và chi tiết sản phẩm để tìm hàng, xem nơi còn hàng rồi thêm vào giỏ. Nhân viên dùng trang quản trị để xem việc, số liệu và thao tác theo quyền sẵn có. Thay đổi này chỉ ảnh hưởng lớp trình bày; không đổi dữ liệu, hợp đồng, quyền hay kết quả nghiệp vụ.

## Mục tiêu / Ngoài phạm vi

**Mục tiêu:**

- Tạo cảm giác dịu, thoáng bằng nền trung tính và chữ tối; dùng Cherry như một dấu hiệu nhận diện nhỏ, có chủ đích.
- Có cùng tinh thần màu sắc ở trang bán hàng và quản trị nhưng không buộc mọi thành phần thư viện phải có cùng màu nhấn.
- Giữ nguyên màu mang nghĩa thành công, cảnh báo, lỗi, còn hàng và hết hàng.
- Bảo đảm tương phản chữ và điều khiển, kể cả khi dùng Cherry.

**Ngoài phạm vi:**

- Không đổi bố cục, phông chữ, biểu tượng nghiệp vụ, nội dung, tương tác, quyền, dữ liệu hoặc quy tắc bán hàng.
- Không làm giao diện tối mới, không đổi hành vi theo sở thích màu của hệ điều hành.
- Không áp dụng Cherry cho toàn bộ nút, liên kết, thanh điều hướng hay bảng dữ liệu.

## Quyết định

### Bảng màu dự thảo

| Vai trò | Màu dự thảo | Cách dùng |
|---|---|---|
| Nền trang bán hàng | `#F4F3EF` | Giữ nền trung tính sáng hiện có |
| Bề mặt | `#FFFFFF` | Giữ thẻ và biểu mẫu sáng |
| Chữ chính / phụ | `#15181E` / `#565C66` | Giữ hệ chữ tối hiện có |
| Cherry trầm | `#A9566A` | Dấu chấm cạnh tên thương hiệu, biểu tượng vị trí giao hàng và dấu chấm nhỏ cạnh tên thương hiệu ở trang quản trị chế độ sáng; không dùng làm mảng nền |
| Cherry sáng | `#E2B6C0` | Dấu chấm thương hiệu nhỏ trong giao diện tối sẵn có của Filament; không thay đổi chế độ tối hiện hành |
| Cherry đậm khi cần tương phản | `#873D52` | Chỉ dùng cho chi tiết tương tác nhỏ cần phân biệt mạnh hơn |
| Hồng phấn | `#F8EEF1` | Nền nhạt cho một vùng chọn nhỏ nếu cần; không đặt chữ Cherry nhỏ lên nền này |
| Thành công, cảnh báo, lỗi, tồn | Giữ màu ngữ nghĩa hiện tại | Không đổi ý nghĩa hoặc gộp vào màu thương hiệu |

Đây là bảng màu đã được người yêu cầu duyệt bằng yêu cầu triển khai ngày 26/12/2026. Tỷ lệ tương phản tính theo sRGB: Cherry `#A9566A` trên trắng khoảng 4,97:1; chữ tối `#15181E` trên hồng phấn khoảng 15,65:1. Không dùng Cherry làm chữ nhỏ trên hồng phấn (khoảng 4,38:1). Các tỷ lệ là phép tính trên mã màu, cần đối chiếu thêm trên giao diện chạy thật.

### Dùng điểm nhấn theo vai trò, không thay màu toàn cục

- Trang bán hàng: dành Cherry cho dấu chấm cạnh tên thương hiệu và biểu tượng vị trí giao hàng. Nút chính, đường chỉ mục, giá, liên kết, bộ lọc và trạng thái chọn dùng màu trung tính; không đổi lấy nét thành Cherry.
- Trang quản trị: dùng màu chính xám trung tính của Filament và dành Cherry cho dấu chấm nhỏ cạnh tên thương hiệu. Giao diện sáng dùng `#A9566A`, giao diện tối sẵn có dùng `#E2B6C0`; không thay đổi chế độ hiển thị hiện hành. Biểu tượng ứng dụng trong khung Flux giữ màu xám; một chấm Cherry nhỏ nằm trong góc biểu tượng, với biến thể sáng tương phản trên nền tối. Trạng thái chọn, báo lỗi và thao tác tiếp tục theo màu có ý nghĩa riêng.
- Rà màu khai báo trực tiếp trong các kiểu riêng để phân biệt màu thương hiệu với màu chức năng; chỉ đổi những vị trí thực sự thuộc nhận diện, không thay màu của công cụ biên tập hay trạng thái nếu chúng không phải điểm nhấn thương hiệu.

Phương án thay thế là đổi tất cả biến cam và màu `primary` sang Cherry; loại bỏ vì sẽ làm Cherry xuất hiện đồng loạt trên nút, trạng thái lấy nét và nhiều thành phần quản trị. Phương án dùng đỏ tươi hoặc mảng đỏ lớn cũng bị loại vì trái với hướng nhẹ nhàng người yêu cầu mô tả.

### Căn cứ giao diện và nguồn

- Kỹ năng đã dùng: `thiet-ke-chuc-nang`. Không có chỉ mục `.codegraph/` ở gốc dự án, nên đã đối chiếu trực tiếp các tệp giao diện, biến màu và điểm cấu hình kể trên.
- Người yêu cầu mô tả cảm hứng bằng ví dụ tai nghe chụp tai và bút Apple chỉ có vài chi tiết màu đỏ. Hồ sơ áp dụng nguyên tắc tiết chế đó; không khẳng định thông tin về sản phẩm Apple sắp ra mắt.
- [Hướng dẫn màu của Apple](https://developer.apple.com/design/human-interface-guidelines/color) khuyến nghị dùng màu nhất quán, tránh để một màu mang nhiều ý nghĩa và cân nhắc khả năng nhận biết ở các chế độ hiển thị. Áp dụng nguyên tắc phân vai màu, không sao chép giao diện Apple.
- [WCAG 2.2 về tương phản tối thiểu](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html) quy định chữ thường tối thiểu 4,5:1; chữ lớn tối thiểu 3:1. Với các dấu hiệu giao diện không phải chữ, kiểm tra theo tiêu chí tương phản của thành phần điều khiển WCAG 2.2.
- `tham-khao/README.md` và `tham-khao/giao-dien-mau/css/nen-tang.css` hiện ghi màu cam đất làm màu hành động. Khi triển khai, cần cập nhật chúng để ghi rõ bảng màu Cherry mới và các màu trạng thái được giữ lại.

### Luồng, dữ liệu và kiểm chứng

Không có điểm vào, dữ liệu, đường dẫn, giao diện lập trình, quyền hoặc tệp thay đổi cơ sở dữ liệu bị tác động. Khách tiếp tục dùng luồng trang chủ → danh mục → chi tiết sản phẩm → giỏ hàng; nhân viên tiếp tục dùng các màn quản trị và phạm vi quyền hiện có. Phản hồi thành công và lỗi nghiệp vụ không đổi.

Kiểm chứng sau khi được duyệt:

1. Rà trang chủ, danh sách và chi tiết sản phẩm; rà trang tổng quan, trang quản trị sản phẩm và màn hình có biểu mẫu/bảng.
2. Kiểm tra màn hình rộng và điện thoại, thao tác bằng chuột và bàn phím, gồm lấy nét, đang chọn, vô hiệu hóa và trạng thái rỗng/lỗi.
3. Đo tương phản trên tổ hợp màu cuối; kiểm tra Cherry chỉ nằm ở chi tiết đã chọn, còn màu trạng thái giữ nguyên.
4. Chạy `npm run build`; chạy kiểm thử giao diện/luồng liên quan nếu có và ghi kết quả thực tế.

### Kết quả kiểm chứng thực tế

- Trang chủ, danh sách, chi tiết `iPhone 17 256GB` và giỏ hàng đang trống đã được mở trên ứng dụng chạy cục bộ. Từ chi tiết sản phẩm, liên kết giỏ hàng mở đúng `/gio-hang`; không thêm hàng hoặc tạo dữ liệu nghiệp vụ.
- Trên trang chi tiết, Cherry hiển thị ở dấu thương hiệu và biểu tượng vị trí giao hàng (`rgb(169, 86, 106)`). Giá và chữ chính giữ màu tối (`rgb(21, 24, 30)`), nền vùng giá và lựa chọn giữ màu trung tính (`rgb(241, 242, 244)`), nút mua giữ màu xám (`rgb(52, 58, 64)`); nhãn còn/hết hàng vẫn theo màu trạng thái.
- Ở màn hình rộng 1440px và điện thoại 390px, trang sản phẩm không tràn ngang; trang chủ trên điện thoại cũng vừa khung nhìn. Lấy nét bàn phím hiển thị viền trung tính 2px (`rgb(66, 84, 102)`).
- Tỷ lệ tương phản đã tính theo mã màu: Cherry `#A9566A` trên trắng 4,97:1; chữ tối `#15181E` trên hồng phấn `#F8EEF1` 15,65:1; Cherry sáng `#E2B6C0` trên xám đậm `#1F2937` 8,17:1.
- Bản mẫu tham khảo đã hiển thị dấu Cherry nhỏ, vùng chọn trung tính và màu thông báo theo ngữ nghĩa.
- Ngày 26/12/2026 đăng nhập trang quản trị bằng tài khoản mẫu chủ doanh nghiệp. Giao diện sáng: chấm thương hiệu `rgb(169, 86, 106)`, nút "Đăng" xám `oklch(0.446 0.03 256.8)`; giao diện tối: chấm Cherry sáng, điều khiển xám. Biểu mẫu thêm sản phẩm bấm lưu khi trống hiện bốn lỗi màu đỏ báo lỗi của Filament, không tạo bản ghi. Danh sách khách hàng ở 375px không tràn ngang, trạng thái rỗng hiện "Không tìm thấy khách nào", lấy nét bàn phím màu xám đậm trung tính. Bảng điều khiển chỉ đổi màu, số liệu và bộ chọn đơn vị giữ nguyên.
- Sửa thẻ `</span>` thừa trong `resources/views/filament/brand-logo.blade.php`.
- `npm run build` thành công; công cụ báo thiếu gói tùy chọn `fontaine` để tối ưu phông chữ, nhưng không ảnh hưởng kết quả biên dịch. `php -l` thành công với bộ cung cấp Filament và các mẫu biểu trưng sáng/tối.

## Rủi ro / Đánh đổi

- [Màu Cherry có thể trông nặng hơn khi đặt cạnh cam cũ] → Rà từng điểm sử dụng, không thay hàng loạt biến màu; duyệt trên trang thật trước khi chốt.
- [Thư viện Filament có thể dùng màu `primary` ở nhiều nơi hơn dự kiến] → Không đổi `primary` thành Cherry; kiểm tra riêng màu trung tính được cấu hình và các thành phần tùy chỉnh.
- [Màu nhạt khó đọc hoặc khác nhau giữa màn hình] → Không dùng hồng phấn làm nền chữ nhỏ Cherry; đo tương phản và kiểm tra trên thiết bị thật.
- [CSS riêng có màu cố định không theo bảng màu chung] → Kiểm kê màu khai báo trực tiếp và chỉ sửa màu thương hiệu, không chạm các màu mang nghĩa trạng thái.

## Kế hoạch chuyển đổi

Không cần chuyển đổi dữ liệu hoặc thay đổi cấu trúc. Sau khi duyệt, cập nhật biến và điểm nhấn ở trang bán hàng, cấu hình trung tính và chi tiết nhận diện ở trang quản trị, rà CSS riêng, cập nhật tài liệu giao diện tham khảo, rồi kiểm tra trên trình duyệt. Nếu kết quả không đạt, quay lui các thay đổi CSS và cấu hình màu; không có dữ liệu nghiệp vụ cần phục hồi.

## Phê duyệt

| Mục | Nội dung |
|---|---|
| Người duyệt | Người yêu cầu |
| Nội dung đã duyệt | Triển khai hướng Cherry nhẹ nhàng, chỉ dùng đỏ ở vài chi tiết nhỏ theo bảng màu dự thảo `#A9566A`; giữ màu trạng thái và không đổi bố cục, nghiệp vụ hoặc quyền |
| Tham chiếu xác nhận | Yêu cầu “thực hiện cho tôi” ngày 26/12/2026 sau khi trình hồ sơ và bảng màu |
