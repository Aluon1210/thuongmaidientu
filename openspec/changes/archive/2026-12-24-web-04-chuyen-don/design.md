## Khảo sát và tái dùng

- `XuLyDonHang::thucHien` (khóa đơn, quyền, phạm vi, trạng thái, nhật ký), `baoCuaHang`, `soLuongCanDung`, `DanhMucWeb::kmGiua` và bán kính giao của `DatHang`.
- Cột `vi_do_giao`, `kinh_do_giao` có sẵn nhưng để trống.

## Quyết định

- Quyền như xử lý đơn, theo cửa hàng đang giữ đơn; cửa hàng nhận có thể ngoài phạm vi, chỉ lộ tên và số km.
- Khóa đơn, rồi tồn của cả hai cửa hàng theo thứ tự id đơn vị để hai đơn chuyển ngược chiều không khóa chéo.
- Nhân viên bấm trên màn hình cũ sau khi đơn đã chuyển thì bị từ chối; khách tự hủy vẫn được.
- Tọa độ ghi khi đặt là của khu vực khách chọn, không phải địa chỉ nhà.
- Giá vốn dòng đơn không đổi lúc chuyển: xác nhận ở nơi mới ghi đè.

## Phê duyệt

CON TỔNG duyệt 6 điểm và thêm 4 điểm thay chủ ngày 24/12/2026, theo lời ủy quyền của chủ.
