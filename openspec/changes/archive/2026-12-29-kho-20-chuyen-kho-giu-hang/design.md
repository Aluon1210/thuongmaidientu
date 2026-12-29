# Thiết kế

## Cách làm

- Dùng lại `GiuHang::theo`, không thêm cách tính mới. Trong giao dịch đã khóa tồn (`GhiKho::khoa`) rồi mới đọc số giữ (khóa chia sẻ), như `DatHang` và `BanTaiQuay`. Giao dịch duyệt phiếu đã tự thử lại khi khóa chéo.
- Chuyển kho: kiểm ở `ChuyenKho::xuat`. Số còn bán được báo ra không âm.
- Kiểm kê: sau `GhiKho::ghi`, gom câu cảnh báo cho các mặt hàng lệch vào thuộc tính không lưu `PhieuKiemKe::$canhBao`; trang phiếu hiện thông báo. Phiếu khớp hết (hoàn thành lúc gửi) không đổi tồn nên không cảnh báo.
- Không đặt kiểm tra trong `GhiKho`: kiểm kê và xác nhận đơn được phép xuất phần đang giữ.

## Phục hồi

Không đổi dữ liệu; quay lui bằng cách bỏ lần lưu phiên bản.
