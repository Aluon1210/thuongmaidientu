# Đề xuất

## Why

`ChuyenKho::xuat` chỉ so với `ton_kho.so_luong`, chưa trừ số đang giữ cho đơn trực tuyến chờ xác nhận (KHO-19). Phiếu chuyển kho mang được hàng đã giữ đi, và đơn sau đó không xác nhận được.

## What Changes

- Duyệt phiếu chuyển kho chỉ xuất được phần còn bán được (tồn trừ số đang giữ); khi bị chặn thì nói rõ còn bao nhiêu, bao nhiêu đang giữ.
- Duyệt phiếu kiểm kê vẫn ghi số đếm thật; khi tồn sau kiểm kê nhỏ hơn số đang giữ thì người duyệt nhận cảnh báo.

Tác nhân: người duyệt phiếu chuyển kho và phiếu kiểm kê. Mục tiêu: đơn trực tuyến khách đã đặt được thì cửa hàng xác nhận được. Ngoài phạm vi: sổ kho, thời điểm trừ tồn, cách tính số giữ. Chưa có nghiệp vụ trả nhà cung cấp nên không có chỗ xuất kho nào khác.

Nghiệm thu: còn 3, giữ 2 thì chuyển 2 bị từ chối kèm lý do, chuyển 1 được; kiểm kê về 1 khi giữ 2 vẫn lưu và có cảnh báo.

Giao diện: không thêm màn hình hay thao tác; chỉ đổi câu báo ở trang phiếu chuyển kho và thêm một thông báo cảnh báo ở trang phiếu kiểm kê khi duyệt.

## Capabilities

### New Capabilities

### Modified Capabilities
- `giu-hang-don-truc-tuyen`: số đang giữ áp dụng cả cho chuyển kho và được cảnh báo khi kiểm kê.

## Impact

`app/Actions/ChuyenKho.php`, `app/Actions/KiemKe.php`, `app/Models/PhieuKiemKe.php`, trang `XemPhieuKiemKe`, kiểm thử. Không đổi cơ sở dữ liệu, quyền.
