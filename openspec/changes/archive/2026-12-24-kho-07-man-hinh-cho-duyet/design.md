## Context

`ChoDuyet::trang`, `ChoDuyet::dem` và `nguoiNhanBao` đã có. Chuông làm theo `XuLyDonHang::baoCuaHang`.

## Goals / Non-Goals

**Goals:** một danh sách cho mọi loại phiếu, duyệt được từ đó, có chuông.

**Non-Goals:** ô "chờ duyệt" ở Tổng quan (BC-05), báo cho người lập khi phiếu được duyệt hay bị từ chối.

## Decisions

- **Duyệt ở trang phiếu**, không đặt nút trên danh sách (chủ chọn ngày 24/12/2026): người duyệt thấy các dòng hàng trước khi bấm.
- **Chuông gắn ở màn hình**, sau khi hàm nghiệp vụ trả về, gom trong `ChoDuyet::bao`. Lỗi gửi được `rescue`, phiếu vẫn lưu.
- **Người nhận** theo `nguoiNhanBao`. Người đang làm ở đơn vị khác phải chuyển đơn vị mới mở được phiếu, nên nội dung chuông ghi tên nơi.

## Đã duyệt

Chủ đồng ý kế hoạch ngày 24/12/2026.

## Kết quả thử ngày 24/12/2026

Trên `khoinghiep-con1.test`: chủ gửi duyệt phiếu chuyển thử #2; quản lý chuỗi A nhận chuông, thấy phiếu ở "Chờ duyệt" (375 và 1440 điểm ảnh, không cuộn ngang), mở được và có nút Duyệt, Từ chối; từ chối xong danh sách trống. Phiếu #2 đã hủy, tồn kho không đổi. Chuông của phiếu nhập và kiểm kê kiểm bằng kiểm thử màn hình, chưa bấm trên trang thật.
