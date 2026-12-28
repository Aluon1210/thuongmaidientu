## Why

Phiếu kiểm kê chỉ ghi người đếm cuối (`nguoi_sua_id`). Người đếm trước đó, nếu có quyền duyệt, vẫn duyệt được phiếu chứa số mình đếm (đã tái hiện bằng kiểm thử).

## What Changes

- Bất kỳ ai từng ghi số đếm trên phiếu kiểm kê (thủ kho, quản lý) không được duyệt, từ chối, không thấy phiếu trong danh sách chờ duyệt và không nhận chuông. Chủ vẫn được.
- Thêm cột `phieu_kiem_ke.nguoi_dem` (JSON, chỉ thêm, không xóa).
- Tiêu chí nghiệm thu: quản lý đếm trước, thủ kho đếm sau cùng mặt hàng thì quản lý đó bị từ chối duyệt; người có quyền duyệt không đếm vẫn duyệt được.

## Capabilities

### New Capabilities

### Modified Capabilities

- `kiem-ke`: người không được tự duyệt gồm mọi người đã ghi số đếm.
- `quy-tac-duyet`: chuông báo cũng bỏ qua những người đó.

## Impact

`App\Actions\KiemKe`, `QuyTacDuyet::locDuyetDuoc`, tệp tạo bảng kho. Không đổi giao diện.
