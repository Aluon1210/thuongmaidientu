## Khảo sát và tái dùng

- Bảng `khach_hang`, `lich_su_diem` có sẵn; `SoDienThoai`; dòng đơn và số đã trả như `TraCuuHoaDon` (QUAY-11); nhật ký `spatie/laravel-activitylog`.
- `DatHang`, `XacMinhSoDienThoai`, `XuLyDonHang` ghi thẳng bảng, không đổi.

## Quyết định

- Quyền `ViewAny`, `View`, `Update`, `Delete:KhachHang`; Quản lý có xem và sửa, xóa chỉ chủ, không tạo tay. Thu ngân, Kế toán, Thủ kho không có.
- Người không phải chủ chỉ thấy, mở, sửa khách **đã có đơn trong phạm vi đơn vị đang làm** (mọi trạng thái, kể cả đã hủy). Tìm số ngoài phạm vi chỉ ra "không tìm thấy", không lộ khách có ở nơi khác.
- Lịch sử: đơn trong phạm vi có cả tiền; đơn ngoài phạm vi chỉ khi có `TraCuu:DonHang` và hiện như QUAY-11 (đơn hoàn thành, không giá). Đơn trả cộng vào số đã trả. Không có giá vốn. Tối đa 50 đơn.
- Điểm là tổng sổ điểm, dùng chung mọi chuỗi.
- Luật số điện thoại và chặn xóa đặt ở mô hình vì chủ vượt qua quy tắc phân quyền: chuẩn hóa, không trùng (không nêu tên khách kia), không đổi số của khách đã có tài khoản web.
- Mọi lần sửa, xóa ghi nhật ký (ai, lúc nào, giá trị cũ và mới): khách chưa có tài khoản mà bị gõ sai số thì người giữ số đó sẽ nhận lịch sử khi xác minh, nên phải lần lại được.

## Phê duyệt

CON TỔNG duyệt 6 điểm và thêm 4 điểm thay chủ ngày 24/12/2026, theo lời ủy quyền của chủ.
