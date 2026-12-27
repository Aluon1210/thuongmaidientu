# Danh sách việc

## 1. Phê duyệt và dịch vụ tự vận hành

- [x] 1.1 Ghi xác nhận của người yêu cầu cho phiên bản `design.md` hiện hành, gồm việc tự vận hành LibreTranslate và dùng tài nguyên máy chủ; kiểm tra có tham chiếu câu xác nhận trước khi sửa mã.
- [x] 1.2 Thêm dịch vụ Docker có nhóm bật riêng, cổng chỉ ở máy cục bộ, phiên bản cố định và nơi lưu mô hình; kiểm tra cấu hình Docker hợp lệ, dịch vụ khởi động được và không làm thay đổi các dịch vụ hiện có.
- [x] 1.3 Cài các mô hình đã thiết kế, xác minh `/languages` và thử dịch Việt → từng ngôn ngữ được bật; ghi phiên bản, dung lượng, bộ nhớ và thời gian thực tế. Không bật ngôn ngữ chưa đạt kiểm tra; trình lại nếu hạ tầng cần phát sinh chi phí.
- [x] 1.4 Cập nhật `docs/khoi-chay-du-an.md`, thêm hướng dẫn dịch tự vận hành và giá trị mẫu trong `.env.example`; kiểm tra lệnh khởi động, dừng riêng dịch vụ và giữ lại mô hình đúng như tài liệu.

## 2. Xử lý dịch và hợp đồng HTTP

- [x] 2.1 Tạo `config/ngon-ngu.php`, phần xử lý tại `app/Modules/Nen/Support`, danh sách ngôn ngữ và ánh xạ Trung phồn thể; kiểm thử cờ tắt, danh sách thiếu mô hình và không gọi dịch vụ khi đích trùng nguồn.
- [x] 2.2 Thêm đường dẫn lấy danh sách và gửi đoạn dịch, bộ kiểm tra đầu vào và bộ điều khiển mỏng; kiểm thử hợp đồng `200`, `413`, `419`, `422`, `429`, `502`, `503`, gồm mã trùng, ngôn ngữ lạ, phản hồi thiếu đoạn và mất kết nối. Dùng dịch vụ giả trong kiểm thử tự động để không phụ thuộc mô hình tải sẵn.
- [x] 2.3 Bổ sung loại trùng, bộ nhớ đệm theo ngữ cảnh, giới hạn tần suất và số yêu cầu đồng thời; kiểm thử hai phiên/hai đơn vị không dùng nhầm bản dịch và không vượt giới hạn khi gọi cùng lúc.
- [x] 2.4 Kiểm tra địa chỉ dịch do cấu hình máy chủ quyết định, không đọc dữ liệu nghiệp vụ qua mã gửi lên, không theo chuyển hướng ra dịch vụ trả tiền; kiểm thử không lộ văn bản và cấu hình nội bộ trong lỗi, đồng thời cập nhật `docs/api-contract.md` theo hợp đồng thực tế.

## 3. Bộ chọn và xử lý văn bản

- [ ] 3.1 Chuyển bản mẫu thành thành phần Blade cùng tài nguyên riêng dùng chung; kiểm tra nút, danh sách, dấu tích, trạng thái dịch, bàn phím, lưu lựa chọn và trường hợp trình duyệt không cho lưu.
- [x] 3.2 Viết bộ thu thập văn bản, chia đợt, bảo toàn nguồn và áp bản dịch dạng chữ; kiểm thử nội dung lồng nhau, đoạn dài, khoảng trắng, phản hồi giống HTML, nhãn trộn số và chuyển ngôn ngữ liên tục.
- [x] 3.3 Đánh dấu các giá trị cần giữ nguyên ở các trang bị tác động: mã, tiền, số lượng, định danh, liên hệ, vùng soạn và điều khiển nhập; kiểm thử thay đổi ngôn ngữ không làm khác giá trị nhập hoặc dữ liệu gửi lên.
- [x] 3.4 Tích hợp các điểm móc Livewire, theo dõi thay đổi Alpine, hộp thoại và thông báo; kiểm thử cập nhật toàn phần/từng phần, điều hướng, nội dung mới thay bản cũ, phản hồi đến muộn và không tạo vòng lặp dịch.
- [x] 3.5 Nạp bộ chọn và tài nguyên đúng một lần ở cửa hàng, xác thực, tài khoản và Filament; kiểm tra các điểm vào thực tế, đồng thời cập nhật tài liệu vị trí tích hợp và cách thêm vùng giữ nguyên.

## 5. Bảng dịch soạn sẵn (quyết định 27/12/2026, làm trước nhóm 4)

- [x] 5.1 Định dạng tệp `lang/giao-dien/<ma>.json` và đường dẫn `GET /ngon-ngu/bang/{ma}`; kiểm thử `200`, `404` cho mã lạ hoặc chưa có bảng, `ETag`, lưu đệm chung và không lộ dữ liệu người dùng.
- [ ] 5.2 Mã JavaScript: tra bảng trước, chữ ngắn (dưới 8 âm tiết) thiếu bảng giữ tiếng Việt và không gửi đi, chỉ đoạn dài gửi dịch tự động; kiểm thử tra bảng, ngưỡng âm tiết, thiếu bảng không báo lỗi.
- [ ] 5.3 Danh sách ngôn ngữ dựa trên bảng dịch; kiểm thử dịch vụ dịch tự động tắt mà nhãn trong bảng vẫn dịch, đoạn dài báo chưa dịch hết.
- [ ] 5.4 Công cụ liệt kê chữ thiếu bảng trên trang; gom chữ giao diện ở cửa hàng, xác thực, tài khoản và Filament; soạn bảng cho 14 ngôn ngữ.
- [ ] 5.5 Chủ duyệt bảng dịch từng ngôn ngữ (chỉ chủ làm được).

## 4. Nghiệm thu liên thông

- [ ] 4.1 Trên trình duyệt thật, với khách vãng lai và khách đã đăng nhập, đi qua trang chủ, cửa hàng, sản phẩm, bài viết, giỏ hàng và tài khoản; kiểm tra cả nhãn lẫn nội dung dữ liệu được dịch, lọc và phân trang vẫn đúng, giỏ hàng không mất. Thực hiện ở 390 × 844 và 1280 × 800 bằng chuột, cảm ứng mô phỏng và bàn phím.
- [ ] 4.2 Với chủ doanh nghiệp và nhân viên giới hạn đơn vị, kiểm tra trang quản trị, mở thẳng bản ghi, đổi đơn vị, hộp thoại, thông báo và biểu mẫu đang nhập; đối chiếu dữ liệu lưu trước/sau, xác nhận không đổi quyền và không mang bản dịch giữa tài khoản.
- [ ] 4.3 Tắt dịch vụ dịch, gây chậm, thiếu mô hình và quá giới hạn; xác nhận trang vẫn sử dụng được, trạng thái phản ánh đúng phần chưa dịch, thử lại có kiểm soát và quay về tiếng Việt khôi phục đúng nội dung mới nhất.
- [ ] 4.4 Chạy kiểm thử liên quan gồm `StorefrontTest`, `TrangChuTest`, `TrangSanPhamTest`, `TrangTinTucTest`, `TaiKhoanKhachTest`, `ProductAdminTest`, `OrgScopeTest` và nhóm xác thực; chạy `composer ci:check`, `npm run build`, ghi lệnh cùng kết quả và giới hạn xác minh vào hồ sơ.
- [ ] 4.5 Rà soát từng yêu cầu trong đặc tả với bằng chứng dịch thật và các phép đo; thử tắt cờ cấu hình để phục hồi, hoàn thiện tài liệu vận hành và ghi xác nhận nghiệm thu trước khi bật tính năng cho người dùng.

## Sau khi hoàn tất

- Lưu trữ hồ sơ bằng `openspec archive doi-ngon-ngu-dich-tu-dong` sau khi hoàn thành kiểm chứng và yêu cầu rà soát của dự án.
- Kiểm tra toàn bộ hồ sơ bằng `openspec validate --all --strict` sau lưu trữ.
