## Why

Trang web có thể giao đơn khách cho cửa hàng chưa khai trương nếu cửa hàng đã có tọa độ và có hàng; hướng dẫn phải dặn để trống tọa độ đến ngày mở. Bán kính giao 100 km nằm cố định trong mã, chủ không chỉnh được (VH-09 phát hiện).

## What Changes

- Cửa hàng có cờ "Nhận đơn trực tuyến", mặc định tắt, kèm ngày bắt đầu nhận đơn (có thể để trống). Chủ hoặc cấp trên của cửa hàng bật ở màn **Đơn vị**.
- Cửa hàng chưa bật (hoặc chưa đến ngày) không nhận đơn web ở mọi đường: đặt hàng, chuyển tay (WEB-04), tự chuyển khi bị từ chối (WEB-12), và không được tính là nơi còn hàng trên trang web. Bán tại quầy, tra cứu tồn nội bộ không đổi.
- Trang **Cài đặt** có ô bán kính giao (km), mặc định 100, áp dụng ngay.
- Tác nhân: chủ, quản lý cấp trên, khách đặt hàng, nhân viên xử lý đơn.
- Nghiệm thu: kiểm thử cho 4 đường trên, đổi bán kính có hiệu lực ngay, người không có quyền không bật được, hai màn dùng được ở 375px.

## Capabilities

### New Capabilities

- `cua-hang-nhan-don`: cờ nhận đơn trực tuyến của cửa hàng, quyền bật và bán kính giao chỉnh được.

### Modified Capabilities

- `gio-hang-dat-hang`: cửa hàng được gán đơn phải đang nhận đơn web và nằm trong bán kính cài đặt.
- `trang-cua-hang`: chỉ cửa hàng đang nhận đơn web mới được tính là nơi còn hàng.

## Impact

`org_units` thêm hai cột; cài đặt `business.ban_kinh_giao_km`; `DanhMucWeb`, `DatHang`, `XuLyDonHang`, `LocSanPham`, `NoiGiao`, biểu mẫu Đơn vị, trang Cài đặt, hướng dẫn mở cửa hàng. Dữ liệu cũ phải bật cờ cho các cửa hàng đang có.
