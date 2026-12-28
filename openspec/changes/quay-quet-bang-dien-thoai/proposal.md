## Why

Khách đông thì một người đứng quầy vừa quét hàng vừa thu tiền sẽ chậm. Chủ muốn mọi nhân viên cửa hàng đều phụ được: cầm điện thoại đã đăng nhập, quét hàng giúp, hàng hiện ngay vào đơn đang mở trên máy tính ở quầy (chủ yêu cầu và duyệt ngày 28/12/2026).

## What Changes

**Tác nhân:** người đứng quầy (đang mở màn "Bán hàng" trên máy tính), nhân viên khác cùng cửa hàng (dùng điện thoại). **Mục tiêu:** thêm hàng vào giỏ của quầy từ điện thoại mà không phải đứng ở máy tính.

- Màn "Bán hàng" có nút "Quét bằng điện thoại". Bấm thì hiện mã QR ghép nối, tên cửa hàng và người đứng quầy; nút "Ngừng" hủy mã. Trong lúc ghép, giỏ tự làm mới mỗi 2 giây; dòng do điện thoại thêm ghi tên người quét.
- Trang mới "Quét hộ" (không có trên menu, vào bằng cách quét mã QR): mở camera điện thoại quét mã vạch hoặc QR của sản phẩm; có ô gõ mã khi camera không đọc được. Mỗi lần quét báo "Đã thêm …" hoặc "Chưa thêm · lý do". Không thu tiền trên điện thoại.
- Thêm hàng từ điện thoại dùng đúng phần kiểm tra của quét trên máy tính (số còn, tối đa số dòng, hàng ngừng bán). Ghi giỏ có khóa để máy tính và điện thoại cùng ghi không làm mất món.
- Quyền: người quét hộ MUST đăng nhập, có quyền bán tại quầy (`BanTaiQuay:DonHang`) và đang làm việc ở đúng cửa hàng của mã. Mã ghép hết hiệu lực khi bấm "Ngừng", khi người đứng quầy không còn ca mở ở cửa hàng đó, hoặc sau 8 giờ.
- Thêm thư viện `barcode-detector` chỉ tải ở trang "Quét hộ", để iPhone (Safari không có sẵn chức năng đọc mã) cũng quét được bằng camera. Tệp `.wasm` phục vụ từ máy chủ của mình, không tải từ mạng ngoài.
- Không đổi: cơ sở dữ liệu, người bán ghi trên đơn (vẫn là người đứng quầy), cách tính tiền, tồn kho, thu tiền.

**Ngoài phạm vi:** điện thoại thu tiền hoặc sửa số lượng, xóa dòng; một điện thoại quét cho nhiều quầy cùng lúc; ghi hoa hồng cho người quét hộ.

**Tiêu chí nghiệm thu:** nhân viên cùng cửa hàng quét mã ghép rồi quét sản phẩm thì sản phẩm hiện trong giỏ máy tính trong vài giây; nhân viên cửa hàng khác, người không có quyền bán, mã đã ngừng hoặc hết ca đều bị từ chối; mã sản phẩm lạ báo rõ trên điện thoại và giỏ giữ nguyên.

## Capabilities

### New Capabilities

Không có.

### Modified Capabilities

- `ban-tai-quay`: thêm yêu cầu quét hộ bằng điện thoại qua mã ghép nối.

## Impact

- `app/Modules/BanTaiQuay`: `Support/GioQuay` (mới, ghi giỏ có khóa), `Support/GhepQuet` (mới, mã ghép), `Filament/Pages/BanHang`, `Filament/Pages/QuetHo` (mới), `Filament/Concerns/ThuTien`.
- `resources/views/filament/pages/ban-hang.blade.php`, `quet-ho.blade.php` (mới); `resources/js/quet-ho.js` (mới), `vite.config.js`, `package.json`.
- Kiểm thử bán tại quầy; tài liệu `docs/nghiep-vu.md`, `docs/api-contract.md`.
