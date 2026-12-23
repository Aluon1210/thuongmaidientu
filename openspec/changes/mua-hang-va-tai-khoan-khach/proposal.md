# Đề xuất

## Why

Trang cửa hàng đã hiện hàng thật nhưng khách chưa mua được: nút giỏ chỉ đếm số trên trình duyệt. Khách cũng chưa có chỗ xem đơn đã mua, và các trang đăng nhập, đăng ký vẫn là giao diện mẫu bằng tiếng Anh.

## What Changes

- Địa chỉ `/` hiện trang sản phẩm, thay trang chào mặc định của Laravel. (Đã thay bằng trang chủ riêng ở thay đổi `trang-chu`.)
- Giỏ hàng thật: chọn biến thể, đổi số lượng, xóa, tạm tính ở `/gio-hang`.
- Đặt hàng thu hộ từ giỏ: tạo đơn trực tuyến và gán cho cửa hàng gần khu vực giao nhất còn đủ hàng.
- Trang `/tai-khoan`: thông tin cá nhân và xác minh số điện thoại bằng mã gửi qua tin nhắn.
- Trang `/tai-khoan/don-hang`: đơn đặt trên trang web, và đơn tại quầy của số điện thoại đã xác minh.
- Trang đăng nhập, đăng ký và các trang liên quan dùng giao diện cửa hàng, bằng tiếng Việt. **BREAKING:** đăng nhập xong về `/` thay cho `/dashboard`.

**Tác nhân:** khách xem trang (xem hàng, bỏ giỏ); khách có tài khoản (đặt hàng, xem đơn, sửa thông tin). Nhân viên dùng trang web như khách; công việc quản trị vẫn ở `/admin`.

**Mục tiêu nghiệp vụ:** khách tự đặt hàng trên trang web và xem lại được lịch sử mua của mình, không xem được của người khác.

**Ngoài phạm vi:** thanh toán QR; màn hình cửa hàng xác nhận và giao đơn trong `/admin`; khách tự hủy đơn; tích và đổi điểm, hạng thành viên; trang chi tiết sản phẩm; chọn nhà cung cấp tin nhắn; lấy tọa độ từ địa chỉ khách nhập.

**Lưu ý trước khi duyệt:**

1. Chưa có màn hình cửa hàng xử lý đơn và chưa có thông báo cho cửa hàng, nên đơn khách đặt sẽ nằm ở *chờ xác nhận*. **Không nên mở đặt hàng cho khách thật trước khi có màn hình đó.**
2. Chưa chọn nhà cung cấp tin nhắn: mã xác minh chỉ ghi vào tệp nhật ký trên máy phát triển; trên máy chủ thật, phần xác minh số điện thoại báo "chưa mở".
3. Chưa có màn hình bán tại quầy, nên hiện chưa phát sinh đơn tại quầy nào; phần gộp đơn chỉ kiểm được bằng dữ liệu kiểm thử.

**Tiêu chí nghiệm thu:**

1. Khách chưa đăng nhập bỏ hàng vào giỏ, đăng nhập, và giỏ còn nguyên.
2. Đặt hàng thành công tạo một đơn trực tuyến *chờ xác nhận*, đúng cửa hàng gần nhất còn đủ hàng, đúng giá trong cơ sở dữ liệu, với một lần thanh toán thu hộ đang chờ; đơn hiện trong lịch sử.
3. Không cửa hàng nào đủ mọi món thì không tạo đơn và khách biết món nào thiếu.
4. Khách không mở được đơn của người khác bằng cách đổi số trên đường dẫn.
5. Đơn tại quầy chỉ hiện sau khi khách nhập đúng mã gửi tới số điện thoại đó.
6. Các trang nêu trên dùng được trên màn hình 375 px và bằng bàn phím.

## Năng lực

### Năng lực mới

- `gio-hang-dat-hang`: giỏ hàng và đặt hàng thu hộ trên trang web.
- `tai-khoan-khach`: đăng ký, đăng nhập, thông tin cá nhân, xác minh số điện thoại, lịch sử đơn hàng.

### Năng lực sửa đổi

Không có. (`trang-cua-hang` chưa được lưu trữ thành đặc tả chính; yêu cầu mới về nút thêm vào giỏ ghi trong `gio-hang-dat-hang`, trang chủ ở thay đổi `trang-chu`.)

## Tác động

`routes/web.php`, `resources/views/pages/⚡cua-hang.blade.php`, `resources/views/layouts/`, `resources/views/pages/auth/`, `resources/css/cua-hang.css`, `config/fortify.php`, `config/app.php`, `lang/`, `app/Actions/`, `app/Support/`, xóa `resources/views/welcome.blade.php`, và các kiểm thử đăng nhập, đăng ký. Không đổi cấu trúc dữ liệu.
