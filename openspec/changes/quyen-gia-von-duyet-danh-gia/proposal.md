# Đề xuất

## Why

Chưa có quyền riêng cho giá vốn: thủ kho đang thấy giá vốn ở Sổ kho và giá nhập trên mọi phiếu nhập trong phạm vi. Chưa vai trò mẫu nào duyệt được đánh giá sản phẩm, nên chỉ chủ duyệt được. Phiên điều phối chốt hai việc này ngày 28/12/2026 (mục 1 và 3 của "Chờ chủ quyết" trong `docs/dieu-phoi.md`).

**Tác nhân:** chủ, quản lý, kế toán, thủ kho. **Mục tiêu:** số tiền vốn và lãi chỉ tới đúng người; đánh giá của khách có người duyệt ngoài chủ.

## What Changes

- Thêm quyền `Xem:GiaVon`, cấp mặc định cho "Kế toán" và "Quản lý" (chủ luôn có). "Thủ kho", "Thu ngân" không có.
- Không có quyền thì máy chủ không trả: giá vốn ở Sổ kho; lãi gộp và giá trị tồn theo giá vốn ở bảng tổng quan; giá nhập, tiền hàng, thuế, tổng tiền của phiếu nhập **do người khác lập** (danh sách, trang xem, trang sửa, danh sách chờ duyệt).
- Thủ kho vẫn lập phiếu và thấy đủ giá trên phiếu của chính mình.
- Cấp `ViewAny:DanhGia`, `View:DanhGia`, `Update:DanhGia` cho "Quản lý" (duyệt, từ chối, trả lời; không xóa). Vẫn chỉ có tác dụng khi đang làm ở đơn vị gốc.

**Vào từ đâu:** không thêm màn hình. Sổ kho, Phiếu nhập hàng, Chờ duyệt, bảng tổng quan, Đánh giá như cũ.

**Tiêu chí nghiệm thu:** đăng nhập bằng thủ kho, mở Sổ kho và phiếu nhập của người khác không thấy số tiền nào; mở phiếu của mình thấy đủ; đăng nhập bằng quản lý ở đơn vị gốc duyệt được một đánh giá.

## Capabilities

### New Capabilities

- `quyen-gia-von`: ai được thấy giá vốn, giá trị tồn theo giá vốn, lãi gộp và giá nhập.

### Modified Capabilities

- `danh-gia-san-pham`: vai trò mẫu "Quản lý" có quyền duyệt đánh giá.

## Impact

`RoleSeeder`, `config/filament-shield.php`, `SoKhoResource`, `PhieuNhapHangResource`, `EditPhieuNhapHang`, `ChoDuyet`, `SoLieuTongQuan`, `BaoCaoBanHang::giaTriTon`. Không đổi cấu trúc dữ liệu. Khi gộp phải chạy `RoleSeeder`. Vai trò chủ tự tạo sẽ không thấy giá vốn cho tới khi chủ tích quyền mới.
