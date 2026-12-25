## Why

Chủ chốt chia mã thành mô-đun theo [bộ ca sử dụng](../../../../docs/ca-su-dung.md) và dời lần lượt từng mô-đun (25/12/2026). `BanTaiQuay` đã xong. `KhachHang` là mô-đun kế tiếp: chỉ 9 tệp, ít nơi gọi, và các thẻ KH-02 đến KH-05 (điểm, hạng) chưa viết. Dời trước thì mã mới vào đúng chỗ ngay.

## What Changes

- Dời 9 tệp vào `app/Modules/KhachHang`, đổi tên đầy đủ của lớp, sửa mọi nơi gọi.
- Khai báo để trang quản trị tìm thấy màn hình "Khách hàng" trong mô-đun.
- Lớp mới của các thẻ KH viết thẳng vào mô-đun.

**Không làm:** đổi hành vi, câu chữ, quyền, địa chỉ, bảng dữ liệu; làm các thẻ KH, WEB-07 hay hồ sơ `diem-thanh-vien-trang-tai-khoan`; dời giao diện Blade, kiểm thử hoặc mô-đun khác.

## Tác nhân và luồng bị tác động

Chủ và quản lý vào "Khách hàng" ở trang quản trị; khách xác minh số ở trang tài khoản. Cả hai không thấy gì khác.

## Tiêu chí nghiệm thu

1. Ba địa chỉ `/admin/khach-hang`, `/admin/khach-hang/{id}`, `/admin/khach-hang/{id}/sua` giữ nguyên; tổng số đường dẫn vẫn là 130.
2. Người không có quyền vẫn bị từ chối; người chỉ quản lý một cửa hàng vẫn không mở được khách ngoài phạm vi.
3. Toàn bộ kiểm thử cũ đạt; chỉ sửa tên lớp trong kiểm thử, không sửa điều kiểm tra.
4. Không còn nơi nào nhắc tên đầy đủ cũ của 9 lớp, trừ hồ sơ lưu trữ.

## Impact

- Đặc tả `mo-dun`: thêm một yêu cầu về quy tắc phân quyền. Không đổi đặc tả về khách hàng.
- Không có tệp thay đổi cơ sở dữ liệu, không có thư viện mới.
