## Khảo sát và tái dùng

- Đường tra và chỉ mục: `docs/co-so-du-lieu.md` mục 5. Mã đơn: `DonCuaKhach::ma`; số điện thoại: `SoDienThoai::chuanHoa`.
- Đơn trả là đơn âm, dòng trả trỏ `dong_goc_id`.

## Quyết định

- `App\Support\TraCuuHoaDon::tim(User, string)`: một ô nhập, thử cả ba cách, khớp đúng. Mã đơn phải đủ dạng `DH000456`, gõ thiếu số không ra đơn khác.
- **Chỉ đơn đã hoàn thành** (`hoan_thanh`): đơn chưa giao xong chưa bán và chưa có hạn bảo hành; đơn đã hủy hoặc giao không thành thì hàng đã về cửa hàng, không còn bảo hành.
- Đơn trả không hiện thành hóa đơn riêng; số lượng của nó cộng vào `da_tra` của dòng gốc.
- Không trả giá, giá vốn hay thông tin khách: các việc của thẻ không cần đến.
- Tối đa 50 đơn mới nhất cho một lần tra.
- Quyền `TraCuu:DonHang` khai ở `custom_permissions`, kiểm trong hàm theo vai trò ở đơn vị đang làm.

## Phê duyệt

Chủ cho CON 2 tự làm ("TỰ ĐỘNG LÀM CHO TÔI"); CON TỔNG giao thẻ ngày 24/12/2026.
