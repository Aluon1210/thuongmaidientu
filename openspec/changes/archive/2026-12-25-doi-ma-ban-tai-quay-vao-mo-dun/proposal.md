## Why

Chủ yêu cầu chia hệ thống thành các mô-đun theo [bộ ca sử dụng](../../../../docs/ca-su-dung.md) trước khi viết tiếp mã (25/12/2026). Khung `app/Modules` đã có nhưng còn rỗng: mã của quầy nằm rải ở bốn thư mục. Nhóm quầy còn 10 trong 13 ca chưa xong, nên dời trước khi viết thẻ kế tiếp thì chỉ phải dời 6 tệp.

## What Changes

- Dời 6 tệp của quầy vào `app/Modules/BanTaiQuay`, đổi tên đầy đủ của lớp, sửa mọi nơi gọi.
- Khai báo để trang quản trị tìm thấy màn hình trong mô-đun.
- Lớp mới của các thẻ QUAY viết thẳng vào mô-đun.
- Cập nhật tài liệu đang ghi ngược: `docs/phan-he.md` ghi "giữ nguyên cách xếp thư mục".

**Không làm:** đổi hành vi, câu chữ, quyền, địa chỉ trang, bảng dữ liệu; dời mô-đun khác; làm thẻ QUAY hay NM; dời giao diện Blade và kiểm thử.

## Tác nhân và luồng bị tác động

Thu ngân và quản lý vào "Bán hàng", "Ca làm", "Tra cứu hóa đơn" như cũ và không thấy gì khác. Người viết mã tìm mã quầy ở một nơi.

## Tiêu chí nghiệm thu

1. Ba trang giữ nguyên địa chỉ, tên, thứ tự trên thanh bên và quyền.
2. Số đường dẫn trước và sau khi dời bằng nhau.
3. Toàn bộ kiểm thử cũ đạt; chỉ sửa dòng `use` trong kiểm thử, không sửa điều kiểm tra.
4. Không còn nơi nào nhắc tên đầy đủ cũ của 6 lớp.

## Impact

- Đặc tả mới: `mo-dun`. Không đổi đặc tả `ban-tai-quay`, `ca-lam`, `tra-cuu-hoa-don`.
- Không có tệp thay đổi cơ sở dữ liệu, không có thư viện mới.
