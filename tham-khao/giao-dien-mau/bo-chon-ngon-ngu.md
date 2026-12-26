# Bản mẫu bộ chọn ngôn ngữ

Ngày khảo sát: 26/12/2026. Mở `bo-chon-ngon-ngu.html` bằng trình duyệt để thử.

## Yêu cầu đã xác nhận

- Người dùng yêu cầu tiếng Việt mặc định, có thể chọn nhiều ngôn ngữ.
- Người dùng đã chọn phạm vi cả trang web và trang quản trị; tự động dịch cả giao diện và nội dung.
- Hai ảnh người dùng gửi trong cuộc trao đổi cho thấy cùng kiểu bộ chọn: nút gọn ở góc trên, biểu tượng dịch, mã ngắn, bảng nổi có cuộn, tên ngôn ngữ bản địa kèm khu vực, dấu tích và nền xanh cho dòng đang chọn.
- Ảnh xác định hình thức giao diện; không xác định nhà cung cấp dịch hoặc cách tạo bản dịch của trang tham khảo.

## Quyết định trong bản mẫu

- Tiếng Việt đứng đầu; tiếng Anh và tiếng Pháp tiếp theo; có đường phân cách trước danh sách còn lại, theo cấu trúc ảnh tham khảo.
- Nút hiện mã của ngôn ngữ đang chọn. Bảng mở bên dưới, căn phải, rộng tối đa 280 điểm ảnh và không tràn màn hình hẹp.
- Tên bản địa và khu vực giúp nhận biết lựa chọn; không dùng cờ quốc gia để đại diện cho ngôn ngữ.
- Chọn một dòng cập nhật mã, nền xanh và dấu tích, sau đó đóng bảng. Bấm ra ngoài hoặc nhấn `Esc` cũng đóng bảng.
- Phím mũi tên, `Home`, `End` di chuyển; `Enter` chọn. Khi chọn hoặc nhấn `Esc`, tiêu điểm quay về nút mở.
- Lựa chọn được nhớ bằng khóa riêng `ban_mau_bo_chon_ngon_ngu` trong trình duyệt. Đây chỉ là cách mô phỏng, chưa phải hợp đồng lưu lựa chọn của ứng dụng.
- Danh sách mở sẵn khi vào bản mẫu để tiện so sánh ảnh. Khi tích hợp thật, mặc định đóng và chỉ mở khi người dùng thao tác.
- Danh sách 18 mục là dữ liệu minh họa. Các biến thể theo quốc gia không có nghĩa dịch vụ dịch sẽ cung cấp bản dịch khác nhau cho từng biến thể.

## Căn cứ từ kho mã

Đã gọi `codegraph explore` trước khi tìm mã; kết quả xác định `AdminPanelProvider`, `StorefrontTest` và `SecurityHeaders`. Lệnh tự làm mới chỉ mục hiện có. Đã đối chiếu các nguồn sau với mã hiện hành:

| Nguồn | Kết quả và hướng dùng lại |
| --- | --- |
| `config/app.php` | Giá trị dự phòng của ngôn ngữ mặc định là `vi`; ngôn ngữ dự phòng bản dịch là `en`. Chưa xác minh giá trị môi trường đang chạy. |
| `resources/views/components/dau-trang.blade.php` | Đầu trang dùng chung ở trang chủ, cửa hàng, sản phẩm, giỏ hàng, tài khoản và tin tức; là điểm đặt bộ chọn trên trang web. |
| `resources/views/layouts/cua-hang.blade.php` | Thuộc tính ngôn ngữ đang cố định `vi`; có chữ tiếng Việt viết trực tiếp và tải riêng tài nguyên giao diện cửa hàng. |
| `app/Providers/Filament/AdminPanelProvider.php` | Trang quản trị có điểm chèn bộ chọn đơn vị và nhiều nhãn tiếng Việt trực tiếp; có thể bổ sung bộ chọn ngôn ngữ ở thanh trên. |
| `resources/views/layouts/auth/simple.blade.php`, `resources/views/partials/head.blade.php` | Đăng nhập và giao diện tài khoản có bố cục riêng; cần bao phủ khi tích hợp. |
| `bootstrap/app.php` | Chưa có lớp kiểm tra yêu cầu để áp dụng ngôn ngữ người dùng chọn. |
| `lang/vi.json`, `lang/vi/` | Có bản dịch tiếng Việt; thay ngôn ngữ cấu hình đơn thuần không dịch các nhãn viết trực tiếp. |
| `tests/Feature/StorefrontTest.php` | Có kiểm thử trang cửa hàng và thao tác lọc Livewire để dùng khi kiểm tra hồi quy. |
| `docs/nghiep-vu.md`, `tham-khao/README.md` | Có luồng trang bán hàng và trang quản trị; không có quyết định sẵn về nhà cung cấp dịch tự động. |

Đã thực hiện hướng dẫn dự án `thiet-ke-chuc-nang`, khảo sát bằng CodeGraph và đọc mã; dùng `ego-browser` để kiểm tra bản mẫu. Chưa kiểm chứng bộ chọn trong ứng dụng thật.

## Kết quả kiểm tra bản mẫu

Đã mở tệp HTML cục bộ trong `ego-browser` và kiểm tra thành công:

- Tiếng Việt được chọn khi chưa lưu lựa chọn.
- Chọn tiếng Pháp cập nhật nút thành `FR` và đóng bảng.
- Tải lại vẫn chọn tiếng Pháp.
- Dùng bàn phím quay về tiếng Việt; phím `End` tới cuối danh sách; `Esc` đóng bảng và trả tiêu điểm.
- Bảng vừa chiều ngang màn hình 390 × 844 và 1280 × 800, không gây cuộn ngang ở màn hình hẹp.
- Bấm ngoài bảng đóng danh sách.

Không chạy bộ kiểm thử ứng dụng hoặc lệnh đóng gói vì chỉ thêm bản mẫu HTML độc lập, không thay đổi tài nguyên đang chạy.

## Phần còn cần chốt

Người dùng đã xác nhận yêu cầu miễn phí hoàn toàn. Phương án được đề xuất là LibreTranslate tự vận hành, không có phí dịch vụ dịch theo lượng chữ nhưng vẫn dùng tài nguyên máy chủ. Hồ sơ đề xuất, đặc tả, thiết kế và danh sách việc nằm tại `openspec/changes/doi-ngon-ngu-dich-tu-dong/`. Việc chọn kiến trúc tự vận hành còn chờ phê duyệt; chưa chạy thử mô hình hoặc xác minh máy chủ đủ tài nguyên.

Bản mẫu chỉ mô phỏng bộ chọn; không gọi dịch vụ ngoài, không dịch nội dung, không ghi dữ liệu nghiệp vụ và chưa tích hợp vào ứng dụng. Chưa có phê duyệt thiết kế kỹ thuật dịch tự động theo bước 6 của `openspec/specs/architecture-first/spec.md`.
