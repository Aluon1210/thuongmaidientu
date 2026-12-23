## Why

Trang chủ, trang danh sách và trang sản phẩm đều nạp toàn bộ sản phẩm rồi mới lọc, nên càng nhiều hàng càng chậm. Thẻ WEB-11: 1.000 sản phẩm mở dưới 2 giây; đổi giá trong `/admin` thì trang khách hiện giá mới ngay.

## What Changes

- Lọc, sắp xếp và phân trang ngay trong truy vấn; mỗi trang chỉ đọc số sản phẩm đang hiện.
- Đệm phần tốn công (mã sản phẩm của trang, số đếm bộ lọc, chỉ mục tìm không dấu), tự xóa khi sản phẩm, giá hoặc tồn đổi.
- Trang danh sách tự tải thêm khi cuộn, có khung chờ, vẫn giữ nút "Xem thêm".
- Không tải ngầm trang kế, không lưu danh sách vào trình duyệt, không đổi cấu trúc dữ liệu, không đổi giao diện quản trị.

## Capabilities

### New Capabilities

Không có.

### Modified Capabilities

- `trang-cua-hang`: thêm yêu cầu đọc theo trang, bộ nhớ đệm và tự tải thêm.

## Impact

`app/Support/DanhMucWeb.php`, `app/Livewire/TrangMuaHang.php`, ba trang khách, `app/Actions/GhiKho.php`, `AppServiceProvider`, `cua-hang.css`, `DuLieuLonSeeder`, kiểm thử, `docs/nghiep-vu.md`.
