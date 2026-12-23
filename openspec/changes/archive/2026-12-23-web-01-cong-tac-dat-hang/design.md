## Bối cảnh

Đơn trực tuyến chỉ được tạo ở `App\Actions\DatHang`, nơi gọi duy nhất là trang giỏ hàng. Cài đặt vận hành đã có ở `BusinessSettings` và trang `ManageBusinessSettings`.

## Quyết định

- Thêm `nhan_don_truc_tuyen` (mặc định `false`) vào `BusinessSettings`, kèm tệp cài đặt mới trong `database/settings/`. Không sửa tệp cũ vì cơ sở dữ liệu dùng chung đã chạy nó. Thuộc tính có giá trị mặc định nên bản chưa chạy `php artisan migrate` hiểu là đang tắt thay vì lỗi.
- Chặn ở đầu `DatHang::handle`, là điểm duy nhất tạo đơn. Giao diện chỉ ẩn để khách không đi vào ngõ cụt.
- `themBienThe` cũng từ chối khi tắt, để trang mở từ trước không báo "Đã thêm vào giỏ".
- Giỏ trong phiên không bị xóa; bật lại thì khách thấy giỏ cũ.
- Quyền bật tắt là quyền sẵn có của trang Cài đặt (`View:ManageBusinessSettings`): chủ doanh nghiệp mặc định, vai trò khác khi được cấp. Không thêm quyền riêng.
- Không thêm bộ nhớ đệm: Spatie nạp cài đặt một lần cho mỗi yêu cầu.

## Phục hồi

Quay lui mã là đủ; dòng cài đặt thừa trong bảng `settings` bị bỏ qua.

## Kiểm chứng (23/12/2026)

- `composer ci:check` đạt: 274 kiểm thử, 269 đạt, 5 bỏ qua. `npm run build` đạt.
- Trên `khoinghiep-con3.test` ở khổ 375 điểm ảnh: bật tắt được trong `/admin/settings`; khi tắt, bốn trang khách không có nút mua hay biểu tượng giỏ, không tràn ngang; tắt trong lúc đang ở giỏ rồi bấm "Đặt hàng" thì bị từ chối, không có đơn mới; nút Back không hiện lại nút mua; bật lại thì giỏ còn nguyên.
- Kích thước HTML khi bật tăng khoảng 1% so với `main` (khoảng trắng do thụt lề), khi tắt nhỏ hơn; số tệp CSS, JS không đổi; CLS bằng 0 trước và sau.
- Không so được LCP trước và sau: máy chủ Vite bật tắt giữa chừng và trình duyệt trong ứng dụng chặn nó. Thời gian máy chủ của thư mục `khoinghiep-con3` cao hơn `khoinghiep.test` cả ở trang không sửa (`/login`, `/up`), nên chênh lệch không do thay đổi này.
- Chưa thử mạng chậm: thẻ này không thêm yêu cầu hay tài nguyên nào.
