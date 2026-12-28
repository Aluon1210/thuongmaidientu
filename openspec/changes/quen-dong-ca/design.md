## Context

Khảo sát ngày 28/12/2026 trên mã hiện tại.

- `CaLamViec::caDeBan()` là chỗ duy nhất hỏi "đã mở ca chưa", luôn gọi trong giao dịch và khóa dòng ca. Không xét ngày mở ca.
- Sáu nơi gọi:

| Nơi gọi | Việc | Ca quên đóng |
| --- | --- | --- |
| `BanTaiQuay::hoanThanh` | ghi đơn bán, thu tiền | **chặn** |
| `ThuTien::daNhanTien` | xác nhận tiền chuyển khoản đã về cho giỏ | **chặn** |
| `DuyetGiamGia::gui` | xin duyệt giảm giá của đơn sắp bán | **chặn** |
| `TraHang::xem`, `TraHang::tra` | trả hàng | giữ nguyên |
| `CaLamViec::nhanThuHo` | nhận tiền thu hộ (QUAY-13) | giữ nguyên |

- Các đường khác ghi vào ca mà không qua `caDeBan`: `XuLyDonHang::hoanThanh` (thu hộ), `HuyDonTaiQuay::huy` (hoàn tiền), `PhieuThuChi` (phiếu thu, chi, nộp). Đều giữ nguyên.
- Múi giờ của ứng dụng là `UTC`; ngày phải tính theo `Asia/Ho_Chi_Minh` (mã hiện có viết `timezone('Asia/Ho_Chi_Minh')`).
- Quản lý xem ca ở "Ca chờ xác nhận" (chỉ ca đã đóng) và chọn ca đang mở khi lập phiếu ở "Sổ quỹ" (không phân biệt ca cũ).

## Goals / Non-Goals

**Goals:** chặn bán và thu tiền mới trên ca mở từ ngày trước; thu ngân biết phải làm gì ngay tại màn bán; người duyệt thấy ca quên đóng ở trang sẵn có.

**Non-Goals:** đóng ca hộ, tự đóng ca, chuông báo, cột hoặc bảng mới, trang mới.

## Decisions

1. **Một luật, một chỗ.** `CaLam::quaNgay()` so ngày của `mo_luc` và `now()` cùng theo `Asia/Ho_Chi_Minh` (nhỏ hơn hôm nay). Thêm `CaLamViec::caBanHomNay(User)`: gọi `caDeBan()` rồi ném `ValidationException` ở khóa `ca` nếu `quaNgay()`. Ba nơi gọi bị chặn đổi sang hàm này; trả hàng và thu hộ giữ `caDeBan()`. Không thêm tham số bật/tắt vào `caDeBan()`: tên hàm riêng dễ thấy hơn một cờ. Kiểm sau khi khóa ca, nên đơn bấm lúc 23:59 mà máy chủ xử lý sau 0 giờ cũng bị từ chối.
2. **Câu báo dùng chung** một hằng hoặc hàm ở `CaLam` để lỗi máy chủ, màn "Bán hàng" và màn "Ca làm" không lệch nhau: "Ca mở từ ngày dd/mm chưa đóng. Đóng ca cũ rồi mở ca mới để bán tiếp."
3. **Màn "Bán hàng":** câu báo (`role="alert"`) thế chỗ dòng "Bạn chưa mở ca" hiện có, kèm nút "Đóng ca cũ" sang `CaLamCuaToi` (cao ít nhất 44px theo quy ước sẵn của trang). Hộp thu tiền được thay bằng cùng câu báo, để thu ngân không nhận tiền khách rồi mới bị từ chối. Quét và sửa giỏ vẫn được; giỏ còn nguyên sau khi mở ca mới. Màn đang mở sẵn lúc qua 0 giờ: lần bấm "Thu tiền" bị máy chủ từ chối với cùng câu, rồi màn vẽ lại.
4. **Màn "Ca làm":** thêm câu nhắc trong khung "Đang trong ca". Form đếm két và đóng ca giữ nguyên.
5. **Người duyệt:** "Ca chờ xác nhận" lấy thêm ca chưa đóng mở từ trước 0 giờ hôm nay, vẫn qua `QuyTacDuyet::locDuyetDuoc`. Thêm cột "Mở lúc"; cột "Đóng lúc" hiện "Quên đóng"; nút "Xác nhận" ẩn với ca chưa đóng (`CaLamViec::xacNhan` đã từ chối "Ca chưa đóng"). Không chọn "Tổng quan" vì đó là số liệu bán, người duyệt không phải ai cũng xem được. Hệ quả có sẵn: người duyệt không thấy ca của chính mình ở đây (họ thấy ở màn bán), chủ thấy hết.

**Hợp đồng và quyền:** không thêm đường dẫn, không đổi quyền, không tệp thay đổi cơ sở dữ liệu, không bổ sung dữ liệu cũ. Phục hồi bằng cách quay lui phiên bản.

**Nguồn giao diện:** kỹ năng dự án `thiet-ke-chuc-nang` (đã đọc hướng dẫn); dùng lại thành phần Filament và bố cục đang có của ba màn, không gọi thêm kỹ năng thiết kế vì không tạo bố cục mới.

## Risks / Trade-offs

- **Trả hàng vẫn làm được trên ca quên đóng** (`TraHang` cần ca đang mở, không xét ngày): tiền hoàn ghi âm vào ca cũ. Đổi hàng thì phần trả được, phần mua mới bị chặn. Giữ nguyên theo quyết định đã chốt, ghi vào báo cáo.
- **Phiếu thu vẫn lập được vào ca quên đóng** ở "Sổ quỹ": đây là thu khác của quản lý hoặc kế toán, không phải tiền bán. Cùng loại: hủy đơn trong ca cũ và tiền thu hộ tự gắn vào ca của người giao.
- **Thu ngân vắng mặt thì ca treo mãi** vì chỉ người mở mới đóng được. Chỉ chặn người đó; đóng hộ là việc khác (phiếu việc QUAY đã đề xuất).
- **Cửa hàng bán qua 0 giờ** phải đóng ca và mở ca mới sau 0 giờ.

## Open Questions

- Có chặn cả lập phiếu thu vào ca quên đóng không? Đề xuất: không (lý do ở trên).

## Ghi nhận duyệt

Chưa duyệt. Người duyệt: phiên điều phối (chủ ủy quyền ngày 28/12/2026).
