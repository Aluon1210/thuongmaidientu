## Why

Máy chủ thật sắp chạy thử nhưng chủ chưa sẵn sàng nhận đơn trên trang web. Cần cách tắt đặt hàng mà khách vẫn xem được sản phẩm (thẻ WEB-01).

## What Changes

- Thêm công tắc "Nhận đơn trên trang web" vào trang Cài đặt trong `/admin`, mặc định tắt. Máy phát triển cài mới thì dữ liệu mẫu bật sẵn.
- Khi tắt, máy chủ (`DatHang`) từ chối tạo đơn, kể cả yêu cầu gửi từ trang mở trước khi tắt.
- Khi tắt, trang khách ẩn mọi nút mua, biểu tượng giỏ và các dòng mời đặt hàng; `/gio-hang` chỉ còn thông báo. Giỏ đã có vẫn được giữ.

Tác nhân: chủ doanh nghiệp (hoặc vai trò được cấp quyền trang Cài đặt) bật tắt; khách xem và đặt hàng. Không đổi việc xử lý đơn đã đặt.

Tiêu chí nghiệm thu: công tắc nằm trong Cài đặt, mặc định tắt; khi tắt vẫn xem hàng được và máy chủ từ chối đơn.

## Capabilities

### New Capabilities

Không có.

### Modified Capabilities

- `gio-hang-dat-hang`: thêm yêu cầu công tắc nhận đơn trực tuyến.

## Impact

`BusinessSettings`, `database/settings/`, `ManageBusinessSettings`, `DatHang`, `DatabaseSeeder`, `TrangMuaHang`, các trang khách, kiểm thử, `docs/nghiep-vu.md`. Không thêm bảng, không thêm thư viện.
