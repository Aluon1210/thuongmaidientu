## Khảo sát

`CodeGraph` không kết nối được nên tìm bằng tìm kiếm văn bản. Áp dụng kỹ năng `thiet-ke-chuc-nang`. Dùng lại: lịch của Laravel (`routes/console.php`), cách báo chuông của `XuLyDonHang::baoCuaHang`, phạm vi và bộ lọc của trang Tổng quan.

## Cách tính

- **Kỳ:** ngày 1–15 và 16 đến cuối tháng, giờ Việt Nam.
- **Đã kiểm kê:** có phiếu `kiem_ke` lập trong kỳ, đang `cho_duyet` hoặc `hoan_thanh`. Phiếu không có cột "gửi lúc" nên tính theo lúc lập, không thêm cột. Đang đếm, bị từ chối (về đang đếm), đã hủy, tồn đầu kỳ: chưa làm.
- **Nơi phải làm:** cửa hàng đang hoạt động, không tính kho.

## Nhắc

- Lệnh `kiem-ke:nhac`, lịch 8 giờ sáng ngày 15 và ngày cuối tháng (hai ngày cuối kỳ).
- Người nhận: nhân viên đang làm việc, được phân công **tại chính cửa hàng** đó với vai trò có `Create:PhieuKiemKe`. Cấp trên không nhận chuông (tránh dồn), xem khối ở Tổng quan.
- Lịch chỉ chạy nơi bật `schedule:run`.

## Khối Tổng quan

Mã khối `chua_kiem_ke`: ai có `ViewAny:PhieuKiemKe` và trong phạm vi có cửa hàng. Đứng cuối trang, rộng cả hàng, theo bộ lọc đơn vị, không theo bộ lọc kỳ. Cột "Kỳ trước" để sang kỳ mới không mất dấu cửa hàng bỏ lỡ.

Bảng của thủ kho có thêm khối này ngoài hàng sắp hết (khác BC-11, theo thẻ KHO-12).

## Phê duyệt

**Đã duyệt:** người yêu cầu đồng ý trực tiếp trong phiên ngày 24/12/2026 ("Đồng ý làm") với kế hoạch KHO-12, giữ cột kỳ trước.

## Kết quả thử trên trang thật (24/12/2026)

`http://khoinghiep-con1.test`, chỉ đọc. Chủ ở 375 điểm ảnh: 5 cửa hàng, không cuộn ngang. Quản lý A01 ở 1440: chỉ cửa hàng A01. Không chạy `kiem-ke:nhac` trên cơ sở dữ liệu chung; chuông kiểm bằng `NhacKiemKeTest`. Máy này chưa bật lịch.
