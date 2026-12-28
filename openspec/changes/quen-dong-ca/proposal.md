## Why

Thu ngân quên đóng ca thì ca hôm trước vẫn mở và vẫn bán được: tiền của hai ngày dồn chung một két, đến lúc đếm không biết thiếu thừa của ngày nào. Chủ đã cho điều phối chốt ngày 28/12/2026 (mục "Quên đóng ca" trong `docs/dieu-phoi.md`).

## What Changes

**Tác nhân:** thu ngân (người mở ca), quản lý cửa hàng và chủ (người theo dõi). **Mục tiêu:** mỗi ca chỉ chứa tiền bán của một ngày theo giờ `Asia/Ho_Chi_Minh`.

- **BREAKING** Ca mở từ ngày trước không ghi được đơn bán mới, không xác nhận được tiền chuyển khoản mới, không trả hàng hoàn tiền và không gửi được yêu cầu giảm giá. Chặn ở lớp nghiệp vụ, không chỉ ở màn hình.
- **BREAKING** Đơn của ca quên đóng không hủy được; đóng ca cũ, mở ca mới rồi dùng "Trả hàng".
- Màn "Bán hàng" (mục Bán hàng trên trang quản trị) báo "Ca mở từ ngày dd/mm chưa đóng. Đóng ca cũ rồi mở ca mới để bán tiếp.", có nút sang "Ca làm", và ẩn hộp thu tiền. Giỏ hàng giữ nguyên.
- Màn "Ca làm" hiện cùng câu nhắc trên ca đang mở. Đóng ca muộn vẫn đếm két và chờ quản lý xác nhận như cũ.
- Màn "Ca chờ xác nhận" liệt kê thêm ca quên đóng trong phạm vi của người duyệt, không có nút xác nhận.
- Không đổi: cơ sở dữ liệu, quyền, cách tính tiền, nhận tiền thu hộ, đơn trực tuyến, phần còn lại của luồng trả hàng và hủy đơn, phiếu thu chi.

**Ngoài phạm vi:** quản lý đóng ca hộ; tự đóng ca lúc 0 giờ; chuông báo quản lý; cửa hàng bán qua đêm (ca mở trước 0 giờ cũng bị chặn sau 0 giờ, đúng như quyết định đã chốt).

**Tiêu chí nghiệm thu:** ca hôm nay bán được; ca hôm qua bị chặn cả từ màn hình lẫn khi gọi thẳng lớp nghiệp vụ; đóng ca cũ rồi mở ca mới thì bán được; ca đang mở khi qua 0 giờ thì bị chặn.

## Capabilities

### New Capabilities

Không có.

### Modified Capabilities

- `ca-lam`: thêm điều kiện ca phải mở trong ngày mới được bán; màn hình nhắc đóng ca cũ; người duyệt thấy ca quên đóng.

## Impact

- `app/Modules/BanTaiQuay`: `Models/CaLam`, `Actions/CaLamViec`, `Actions/BanTaiQuay`, `Actions/DuyetGiamGia`, `Actions/TraHang`, `Actions/HuyDonTaiQuay`, `Filament/Concerns/ThuTien`, `Filament/Pages/CaChoXacNhan`.
- `resources/views/filament/pages/ban-hang.blade.php`, `ca-lam-cua-toi.blade.php`.
- Kiểm thử ca, bán tại quầy; tài liệu `docs/dieu-phoi.md`, `docs/api-contract.md`, `docs/huong-dan/quan-ly-cua-hang.md`, `docs/ca-su-dung.md`.
