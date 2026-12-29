# Các mô-đun của hệ thống

Mười hai mô-đun: chín theo chín nhóm trong [bộ ca sử dụng](../../docs/ca-su-dung.md), thêm hai mô-đun dùng chung `XacThuc` và `ThanhToan` (chủ duyệt 25/12/2026) và `BaoHanh` (chủ duyệt 29/12/2026). `BanTaiQuay`, `DonTrucTuyen`, `KhachHang`, `NoiDung`, `BaoCao` và `HoaDonVanHanh` đã có mã. Các mô-đun khác mới là khung thư mục: mã đang chạy vẫn ở chỗ cũ, README của từng mô-đun ghi rõ tệp nào thuộc về nó.

| Nhóm | Mô-đun | Lo việc | Số ca | Tệp đang ở chỗ cũ |
|---|---|---|--:|--:|
| 1 | [`Nen`](Nen/README.md) | Nền: tổ chức, tài khoản, quyền | 9 | 33 |
| 2 | [`SanPham`](SanPham/README.md) | Sản phẩm | 6 | 26 |
| 3 | [`Kho`](Kho/README.md) | Kho | 16 | 55 |
| 4 | [`BanTaiQuay`](BanTaiQuay/README.md) | Bán tại quầy và ca làm | 13 | 0, đã dời |
| 5 | [`DonTrucTuyen`](DonTrucTuyen/README.md) | Đơn trực tuyến | 16 | 0, đã dời |
| 6 | [`KhachHang`](KhachHang/README.md) | Khách hàng và điểm | 7 | 0, đã dời |
| 7 | [`NoiDung`](NoiDung/README.md) | Nội dung trang web | 8 | 0, đã dời |
| 8 | [`BaoCao`](BaoCao/README.md) | Báo cáo, chỉ tiêu, hoa hồng | 8 | 0, đã dời |
| 9 | [`HoaDonVanHanh`](HoaDonVanHanh/README.md) | Hóa đơn điện tử và vận hành | 5 | 0 |
| Bán hàng | [`BaoHanh`](BaoHanh/README.md) | Tiếp nhận, xử lý và trả máy bảo hành | – | 0 |
| Dùng chung | [`XacThuc`](XacThuc/README.md) | Đăng nhập, đăng ký, mật khẩu | 4 | 4 |
| Dùng chung | [`ThanhToan`](ThanhToan/README.md) | Ghi và đổi trạng thái thanh toán | 5 | Chưa có lớp riêng |

## Thư mục con

| Thư mục | Để gì |
|---|---|
| `Actions` | Nghiệp vụ có ghi dữ liệu |
| `Support` | Đọc, tính toán, tra cứu |
| `Models`, `Policies` | Mô hình và quy tắc phân quyền |
| `Filament` | Màn hình trong trang quản trị |
| `Http`, `Livewire` | Bộ điều khiển và thành phần của trang khách |
| `Listeners` | Nghe sự kiện "đơn đã xong", "đơn đã hủy" |
| `Notifications`, `Jobs`, `Console` | Thư báo, việc chạy nền, lệnh chạy theo lịch |

## Quy tắc

1. Mô-đun chỉ ghi bảng của mình. Muốn đổi bảng của mô-đun khác thì gọi lớp của mô-đun đó, ví dụ trừ tồn phải qua `GhiKho`.
2. `Actions`, `Support`, `Models` không gọi lớp trong `Filament`.
3. Hàm dùng chung cho nhiều mô-đun đặt ở `Nen`.
4. Tệp thay đổi cơ sở dữ liệu, giao diện Blade, đường dẫn và kiểm thử vẫn ở `database`, `resources/views`, `routes`, `tests`.
5. **Chỉ tạo mô-đun cho mã mình tự viết.** Phần thư viện đã đóng gói thì dùng thẳng, không bọc thêm lớp: gửi thư và chuông thông báo (Laravel, Filament), ảnh (`medialibrary`), nhật ký thao tác (`activitylog`), vai trò và quyền (`permission`). Thư báo của mô-đun nào để trong `Notifications` của mô-đun đó. Khi có mã chung thật sự cho nhiều mô-đun thì mới tách mô-đun mới.

## Trước khi đặt lớp đầu tiên vào đây

Các lớp tự nạp được theo tên `App\Modules\...`, nhưng Filament chưa tự tìm màn hình trong thư mục này. Phần cần làm cùng lần đưa lớp đầu tiên vào:

- **Màn hình quản trị:** thêm `discoverResources`, `discoverPages`, `discoverWidgets` cho mô-đun ở `AdminPanelProvider`, theo mẫu của `BanTaiQuay`, `KhachHang`, `NoiDung`. Không dùng dấu `*`: trên Windows Filament ghép sai tên lớp, trang biến mất.
- **Quy tắc phân quyền:** để mô hình và `Policy` trong cùng một mô-đun thì Laravel tự tìm thấy. Không dời riêng một trong hai, vì quyền sẽ không được áp đúng.
- **Lệnh:** khai báo ở `routes/console.php`. **Lớp nghe sự kiện:** khai báo ở `AppServiceProvider`, ví dụ `TichDiem` nghe `DonHoanThanh`.
- **Dời mô hình có sẵn:** kiểm tra `morphMap`, vì tên lớp `User` đang được lưu trong bảng phân công.
