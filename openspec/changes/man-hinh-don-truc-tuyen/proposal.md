# Đề xuất

## Why

Khách đã đặt được hàng thu hộ trên trang web (thay đổi `mua-hang-va-tai-khoan-khach`), nhưng `/admin` chưa có chỗ xử lý và cửa hàng không được báo. Đơn nằm mãi ở `cho_xac_nhan`, tồn kho không trừ, tiền thu hộ không được ghi, hàng không có hạn bảo hành.

## What Changes

- Mục mới **Bán hàng › Đơn trực tuyến** trong `/admin`: danh sách đơn theo trạng thái và trang chi tiết từng đơn, chỉ trong phạm vi đơn vị đang làm.
- Bốn thao tác: **Xác nhận và giao**, **Hủy đơn**, **Đã giao, đã thu tiền**, **Giao không thành**.
- Trừ tồn kho và ghi sổ kho khi xác nhận; cộng lại khi giao không thành.
- Ghi số sê-ri lúc xác nhận; ghi hạn bảo hành và nhận tiền thu hộ lúc giao xong.
- Cửa hàng được báo đơn mới bằng **chuông thông báo** trong `/admin` và **số đơn chờ** cạnh tên mục.
- Quyền mới `ViewAny:DonHang`, `View:DonHang`, `XuLy:DonHang`; cấp sẵn cho vai trò mẫu.

**Tác nhân:** nhân viên cửa hàng có quyền xử lý đơn (quản lý, thu ngân); nhân viên giao hàng (được chọn trên đơn, không nhất thiết dùng máy); quản lý chuỗi, vùng, kế toán và chủ (theo dõi trong phạm vi của mình); khách (thấy trạng thái và hạn bảo hành ở `/tai-khoan/don-hang`).

**Mục tiêu nghiệp vụ:** mọi đơn trực tuyến được cửa hàng được gán đưa tới kết thúc (hoàn thành, giao không thành hoặc đã hủy), tồn kho và tiền khớp với việc đã làm.

**Vào từ đâu:** chuông thông báo, hoặc mục "Đơn trực tuyến" trên thanh bên của `/admin`.

**Ngoài phạm vi:** bán tại quầy; thanh toán QR; chuyển đơn sang cửa hàng khác; tách đơn; khách tự hủy đơn; đơn trả hàng; ca làm và chốt két; tích điểm, hạng thành viên (cộng bù được sau từ các đơn hoàn thành); báo cho khách qua thư hoặc tin nhắn; báo cho cửa hàng qua thư, tin nhắn hoặc điện thoại; phí giao hàng; in phiếu giao; tra cứu hóa đơn toàn chuỗi.

**Tiêu chí nghiệm thu:**

1. Khách đặt hàng xong, nhân viên cửa hàng được gán đang mở `/admin` thấy thông báo mới trong vòng một phút.
2. Xác nhận đơn: đơn sang `dang_giao` với người giao, tồn kho cửa hàng giảm đúng số lượng, sổ kho có dòng trỏ về đơn.
3. Không đủ tồn thì không xác nhận được, báo rõ món thiếu, không có gì thay đổi.
4. Giao xong: đơn `hoan_thanh`, lần thanh toán thu hộ `da_thanh_toan`, dòng hàng bảo hành có ngày hết hạn.
5. Giao không thành: tồn kho trở lại như trước khi xác nhận.
6. Người ở cửa hàng khác không thấy đơn trong danh sách và không mở được bằng đường dẫn.
7. Hai người cùng bấm trên một đơn thì chỉ một thao tác có hiệu lực.

## Năng lực

### Năng lực mới

- `xu-ly-don-truc-tuyen`: cửa hàng được báo, xem và xử lý đơn đặt trên trang web.

### Năng lực sửa đổi

Không có. Đặc tả `ban-hang` và `kho` đã quy định dữ liệu; thay đổi này thực hiện đúng các yêu cầu đó.

## Tác động

`app/Actions/XuLyDonHang.php` (mới), `app/Actions/DatHang.php` (thêm bước báo cửa hàng), `app/Models/DonHang.php` và `ChiTietDonHang.php` (mới), `app/Policies/DonHangPolicy.php` (mới), `app/Filament/Resources/DonHang/` (mới), `app/Providers/Filament/AdminPanelProvider.php`, `app/Providers/AppServiceProvider.php`, `config/filament-shield.php`, `database/seeders/RoleSeeder.php`, một tệp thay đổi cơ sở dữ liệu tạo bảng `notifications` có sẵn của Laravel. Không đổi bảng nghiệp vụ nào.

Phụ thuộc: thay đổi `mua-hang-va-tai-khoan-khach` (mã còn chưa lưu phiên bản).
