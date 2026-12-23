# Đề xuất

## Why

Trang đầu `/admin` chỉ có khung tài khoản và khung giới thiệu Filament: chủ, quản lý vùng và quản lý cửa hàng không biết kinh doanh ra sao, còn đơn nào chờ, hàng nào hết. Mục 10 của `docs/nghiep-vu.md` đã định bảng tổng quan nhưng chưa làm.

## What Changes

- Trang đầu `/admin` hiện **bảng tổng quan**, mỗi người chỉ thấy số liệu trong phạm vi đơn vị đang làm.
- Lọc theo **kỳ** (tháng này, tháng trước, khoảng ngày) và **đơn vị** trong phạm vi.
- Ô số liệu: doanh thu, lãi gộp, số đơn bán, giá trị tồn kho, đơn trực tuyến chờ xác nhận và đang giao.
- Bảng: doanh thu theo chuỗi, 10 hàng bán chạy, hàng hết hoặc sắp hết.
- Quyền mới `View:TongQuan`, cấp sẵn cho vai trò "Quản lý" và "Kế toán".
- Bỏ khung giới thiệu Filament khỏi trang đầu.

**Tác nhân:** chủ doanh nghiệp (cũng là giám đốc), quản lý chuỗi, vùng, tỉnh, cửa hàng, kế toán.

**Mục tiêu nghiệp vụ:** mở `/admin` là biết kỳ này bán được bao nhiêu và việc gì cần làm ngay.

**Vào từ đâu:** đăng nhập `/admin` hoặc mục "Bảng điều khiển" trên thanh bên. Ô đơn chờ dẫn sang "Đơn trực tuyến", ô doanh thu dẫn sang "Xếp hạng cửa hàng".

**Luồng khác chịu tác động:** trang "Xếp hạng cửa hàng" dùng chung cách tính kỳ và doanh thu; hành vi giữ nguyên.

**Ngoài phạm vi:** biểu đồ theo ngày, so với kỳ trước, chỉ tiêu và hoa hồng (chờ chốt), hàng chờ duyệt (chưa có màn hình kho và bán tại quầy), đặt mức tồn tối thiểu, xuất tệp.

**Tiêu chí nghiệm thu:**

1. Quản lý cửa hàng A01 chỉ thấy số của A01; quản lý chuỗi A thấy cả chuỗi A, không thấy chuỗi B; chủ thấy tất cả.
2. Doanh thu cùng kỳ, cùng phạm vi bằng tổng doanh thu ở "Xếp hạng cửa hàng".
3. Người không có quyền `View:TongQuan` không thấy số liệu nào.
4. Chưa có dữ liệu thì hiện 0đ và thông báo trống, không lỗi.

## Capabilities

### New Capabilities

- `bang-tong-quan`: người quản lý xem tình hình bán hàng, đơn chờ và tồn kho trong phạm vi của mình.

### Modified Capabilities

Không.

## Impact

`app/Filament` (trang đầu, thành phần số liệu mới, `XepHangCuaHang`), `app/Support`, `AdminPanelProvider`, `config/filament-shield.php`, `RoleSeeder`, kiểm thử, `docs/nghiep-vu.md`. Không đổi cấu trúc dữ liệu, không thêm thư viện.
