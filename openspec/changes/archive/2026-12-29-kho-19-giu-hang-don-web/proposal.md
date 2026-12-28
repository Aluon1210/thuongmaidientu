## Why

Tồn chỉ bị trừ khi đơn trực tuyến sang `dang_giao`. Đơn `cho_xac_nhan` không giữ hàng, nên quầy vẫn bán mất món khách đã đặt. Thử 111 đơn trực tuyến cùng lúc với 148 đơn tại quầy thì 5 đơn đặt được nhưng quản lý không xác nhận được vì "Không đủ hàng trong kho" (thẻ KHO-19).

## What Changes

- "Còn bán được" của một mặt hàng ở một cửa hàng = tồn trừ tổng số lượng của các đơn trực tuyến `cho_xac_nhan` đã xếp về cửa hàng đó.
- Quầy bán, đặt hàng trực tuyến, chuyển và từ chối đơn, trang web, trang tra cứu còn hàng dùng số này. Quầy báo rõ số đang giữ.
- Đơn hủy, hết hạn hoặc đã xác nhận tự hết giữ, vì số giữ tính từ trạng thái đơn.
- Đặt hàng trực tuyến khóa tồn trước khi chọn cửa hàng, để hai khách không giữ trùng một món.

**Tác nhân:** khách đặt trên trang web, thu ngân, quản lý cửa hàng, nhân viên tra cứu.
**Không làm:** đổi sổ kho hay cột `ton_kho.so_luong`, trừ tồn sớm, đổi thông báo; không áp cho chuyển kho, kiểm kê, mức tồn tối thiểu, hàng sắp hết, báo cáo (các màn đó đếm hàng thực có).
**Nghiệm thu:** còn 2, đơn web chờ giữ 2 thì quầy không bán được và báo lý do; hủy đơn thì bán được; đặt trực tuyến không xếp vào cửa hàng đã bị giữ hết; xác nhận đơn trừ tồn đúng một lần.

## Capabilities

### New Capabilities

- `giu-hang-don-truc-tuyen`: giữ hàng cho đơn trực tuyến đang chờ xác nhận.

### Modified Capabilities

## Impact

Một lớp tính số đang giữ trong mô-đun `DonTrucTuyen`; `HangTaiQuay`, `DatHang`, `XuLyDonHang` (chỉ phần chọn cửa hàng và xóa bộ nhớ tạm), `ChotDonChoTraTien`, `DanhMucWeb`, `LocSanPham`, `TrangMuaHang`, `TraCuuConHang`, `DonHangResource`, màn bán hàng. Không có tệp thay đổi cơ sở dữ liệu.
