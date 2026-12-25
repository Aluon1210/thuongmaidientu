# Proposal

## Why

Chủ đã chốt cách tính hoa hồng (% theo nhóm hàng, sản phẩm đặt riêng theo % hoặc số tiền mỗi cái) nhưng chưa có nơi đặt mức. BC-08 (tính hoa hồng cho đơn) cần một nguồn mức duy nhất, tra cứu nhanh, không đổi số đã tính khi mức sau này thay đổi.

## What Changes

- Thêm bảng `quy_tac_hoa_hong`: mỗi dòng gắn với một nhóm hàng HOẶC một sản phẩm (đúng một trong hai), có kiểu (% hoặc số tiền), mức, ngày áp dụng, người đặt; không trùng theo đối tượng và ngày áp dụng.
- Thêm `QuyTacHoaHong::mucCho(sản phẩm, ngày)`: trả về mức áp dụng, chọn theo thứ tự sản phẩm → nhóm gần nhất → nhóm cha dần lên; không có thì mức 0. Trong cùng một đối tượng lấy quy tắc mới nhất có ngày áp dụng không sau ngày hỏi.
- Quy tắc đã tới ngày áp dụng thì không sửa, không xóa; đổi mức chỉ bằng cách thêm quy tắc mới có ngày áp dụng sau. Nhờ vậy đổi quy tắc không đổi số đã tính cho các đơn trước đó.
- Thêm màn hình đặt quy tắc hoa hồng: chọn nhóm hàng hoặc sản phẩm, đặt kiểu và mức, ngày áp dụng; xem mức đang áp dụng hôm nay và mức sắp tới. Chỉ Chủ vào được, kiểm ở máy chủ, không thêm quyền cho vai trò khác.
- Không làm: tính hoa hồng cho đơn hàng thật (BC-08), hoa hồng theo bậc doanh số, xuất tệp.

## Capabilities

### New Capabilities

- `quy-tac-hoa-hong`: đặt và tra cứu mức hoa hồng theo nhóm hàng hoặc sản phẩm, có hiệu lực theo ngày, không đổi số đã tính khi đổi mức.

### Modified Capabilities

(không có)

## Impact

Bảng mới `quy_tac_hoa_hong` trong mô-đun `BaoCao`; lớp mới `App\Modules\BaoCao\Models\QuyTacHoaHong` và màn hình Filament đặt quy tắc. Không sửa luồng bán hàng, tính doanh thu hay báo cáo hiện có.
