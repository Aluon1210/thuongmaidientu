# Thiết kế

## Nhận ra từng bảng theo quyền

`App\Support\BangTongQuan::khoi(User $user): array` trả danh sách khối được xem. Xét lần lượt, theo quyền của phân công đang dùng:

| Điều kiện | Bảng | Khối |
|---|---|---|
| Chủ (`isOwner()`, vai trò hệ thống, có mọi quyền nên không phân biệt được bằng quyền) | Chủ | đủ bảy khối |
| `View:TongQuan` và `XuLy:DonHang` | Quản lý | bảy khối trừ `theo_chuoi` |
| `View:TongQuan`, không `XuLy:DonHang` | Kế toán | đủ bảy khối, như hiện nay |
| Không `View:TongQuan`, có `ViewAny:DonHang` | Nhân viên bán | `don_cho` |
| Không `View:TongQuan`, có `ViewAny:BienDongKho` | Nhân viên kho | `hang_sap_het` |

Hai dòng cuối cộng dồn: vai trò tự tạo có cả hai quyền thì thấy cả hai khối.

`XuLy:DonHang` tách Quản lý khỏi Kế toán vì nó đúng với việc riêng của quản lý (xử lý đơn). Không chọn `Duyet:ChungTu`: quyền này nói về duyệt phiếu, mà ô chờ duyệt chưa có (BC-05). Không thêm quyền "loại bảng": chủ sẽ phải hiểu thêm một ô chọn, và phải chạy lại `RoleSeeder` mới giữ được bảng hiện tại cho Kế toán.

Hệ quả: chủ cấp thêm "Xử lý đơn trực tuyến" cho Kế toán thì người đó chuyển sang bảng quản lý.

Thẻ ghi "gồm" nên không bỏ ô nào đang có; riêng so sánh giữa các chuỗi là của chủ, quản lý đã có "Xếp hạng cửa hàng" kèm cột chuỗi (CON TỔNG duyệt thay chủ, `docs/lich-su-duyet-thay.md`). "Việc đang tồn đọng" là đơn chờ xác nhận, đang giao và hàng hết; phiếu chờ duyệt để BC-05.

## Chặn ở máy chủ

Filament gọi `canView()` ở mọi yêu cầu Livewire (`bootCanAuthorizeAccess`), nên mỗi thành phần chỉ cần trả `canView()` theo khối của nó; gọi thẳng thì nhận 403. `SoLieuTongQuan` chứa nhiều khối nên chỉ truy vấn và tạo ô của khối được xem. Phạm vi đơn vị giữ nguyên `BaoCaoBanHang::phamVi`; bộ lọc gửi thẳng vẫn bị giao với phạm vi.

Cách tính doanh thu không đổi, vẫn chung với "Xếp hạng cửa hàng".

Bố cục hiện tại giữ nguyên nên trang đầu dùng được trước khi CON 1 làm mục 3.
