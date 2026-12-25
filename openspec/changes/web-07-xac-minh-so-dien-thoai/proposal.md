## Why

Khách cần chứng minh số điện thoại là của mình mới xem được đơn mua tại quầy. Máy chủ thật đang khóa việc này vì chưa có dịch vụ tin nhắn, và chủ đã chốt tự viết, không mua dịch vụ.

## What Changes

- Đảo chiều tin nhắn: trang web hiện mã, khách nhắn mã từ chính số đó tới số của công ty, nhân viên đối chiếu rồi xác nhận.
- **Bảng mới** `yeu_cau_xac_minh_so`. **Cài đặt mới** "Số điện thoại nhận tin xác minh". **Quyền mới** `XacMinhSo:KhachHang`.
- Bỏ lớp `TinNhan` và việc khách nhập mã trên trang.
- **Không làm:** xác minh bằng mã đơn đã mua, đọc tin nhắn tự động, chuông báo cho nhân viên.
- **Nghiệm thu:** chưa xác nhận thì không thấy lịch sử của số đó; mã quá 24 giờ bị từ chối; không có quyền thì không xác nhận được.

## Capabilities

### Modified Capabilities

- `tai-khoan-khach`: đổi cách xác minh số điện thoại, thêm phần việc của nhân viên.

## Impact

`XacMinhSoDienThoai`, `pages/tai-khoan`, một trang mới trong `KhachHangResource`, `BusinessSettings` và trang Cài đặt, `config/filament-shield.php`, `TaiKhoanKhachTest`; xóa `TinNhan`.
