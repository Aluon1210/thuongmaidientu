## Context

Khảo sát ngày 28/12/2026 trên mã hiện tại.

- `CaLamViec::caDeBan()` là chỗ duy nhất hỏi "đã mở ca chưa", luôn gọi trong giao dịch và khóa dòng ca. Không xét ngày mở ca.
- Sáu nơi gọi:

| Nơi gọi | Việc | Ca quên đóng |
| --- | --- | --- |
| `BanTaiQuay::hoanThanh` | ghi đơn bán, thu tiền | **chặn** |
| `ThuTien::daNhanTien` | xác nhận tiền chuyển khoản đã về cho giỏ | **chặn** |
| `DuyetGiamGia::gui` | xin duyệt giảm giá của đơn sắp bán | **chặn** |
| `TraHang::xem`, `TraHang::tra` | trả hàng, hoàn tiền từ két | **chặn** (điều phối bổ sung 28/12) |
| `CaLamViec::nhanThuHo` | nhận tiền thu hộ (QUAY-13) | giữ nguyên |

- Các đường khác ghi vào ca mà không qua `caDeBan`: `XuLyDonHang::hoanThanh` (thu hộ), `PhieuThuChi` (phiếu thu, chi, nộp): giữ nguyên. `HuyDonTaiQuay::huy` (hoàn tiền vào ca của đơn): **chặn** khi ca đó `quaNgay()`, báo "Ca của đơn này mở từ ngày dd/mm chưa đóng nên không hủy được. Đóng ca cũ, mở ca mới rồi dùng Trả hàng."
- Múi giờ của ứng dụng là `UTC`; ngày phải tính theo `Asia/Ho_Chi_Minh` (mã hiện có viết `timezone('Asia/Ho_Chi_Minh')`).
- Quản lý xem ca ở "Ca chờ xác nhận" (chỉ ca đã đóng) và chọn ca đang mở khi lập phiếu ở "Sổ quỹ" (không phân biệt ca cũ).

## Goals / Non-Goals

**Goals:** chặn bán, thu tiền mới, hoàn tiền trả hàng và hủy đơn trên ca mở từ ngày trước; thu ngân biết phải làm gì ngay tại màn bán; người duyệt thấy ca quên đóng ở trang sẵn có.

**Non-Goals:** đóng ca hộ, tự đóng ca, chuông báo, cột hoặc bảng mới, trang mới.

## Decisions

1. **Một luật, một chỗ.** Điều kiện "ca còn bán được" là `CaLam::quaNgay()` và `CaLamViec::caHomNay(User $nguoi, string $deLam = 'bán tiếp'): CaLam` (`$deLam` hoàn tất câu báo, trả hàng truyền "trả hàng"); nhánh `tra-hang-don-truc-tuyen` gọi lại `caHomNay()` trong giao dịch trước khi hoàn tiền. `CaLam::quaNgay()` so ngày của `mo_luc` và `now()` cùng theo `Asia/Ho_Chi_Minh` (nhỏ hơn hôm nay). `caHomNay()` gọi `caDeBan()` rồi ném `ValidationException` ở khóa `ca` nếu `quaNgay()`. `BanTaiQuay::hoanThanh`, `DuyetGiamGia::gui`, `ThuTien::daNhanTien`, `TraHang::xem` và `TraHang::tra` đổi sang hàm này (luồng trả hàng QUAY-10 không sửa gì khác); thu hộ giữ `caDeBan()`. Không thêm tham số bật/tắt vào `caDeBan()`: tên hàm riêng dễ thấy hơn một cờ. Kiểm sau khi khóa ca, nên đơn bấm lúc 23:59 mà máy chủ xử lý sau 0 giờ cũng bị từ chối.
2. **Câu báo dùng chung** một hằng hoặc hàm ở `CaLam` để lỗi máy chủ, màn "Bán hàng" và màn "Ca làm" không lệch nhau: "Ca mở từ ngày dd/mm chưa đóng. Đóng ca cũ rồi mở ca mới để bán tiếp."
3. **Màn "Bán hàng":** câu báo (`role="alert"`) thế chỗ dòng "Bạn chưa mở ca" hiện có, kèm nút "Đóng ca cũ" sang `CaLamCuaToi` (cao ít nhất 44px theo quy ước sẵn của trang). Hộp thu tiền được thay bằng cùng câu báo, để thu ngân không nhận tiền khách rồi mới bị từ chối. Quét và sửa giỏ vẫn được; giỏ còn nguyên sau khi mở ca mới. Màn đang mở sẵn lúc qua 0 giờ: lần bấm "Thu tiền" bị máy chủ từ chối với cùng câu, rồi màn vẽ lại.
4. **Màn "Ca làm":** thêm câu nhắc trong khung "Đang trong ca". Form đếm két và đóng ca giữ nguyên. **Màn "Đơn trong ca":** cùng câu nhắc và nút "Đóng ca cũ", ẩn nút "Hủy đơn". Câu nhắc kèm nút là tệp dùng chung `filament/partials/ca-qua-ngay`.
5. **Người duyệt:** "Ca chờ xác nhận" lấy thêm ca chưa đóng mở từ trước 0 giờ hôm nay, vẫn qua `QuyTacDuyet::locDuyetDuoc`. Thêm cột "Mở lúc"; cột "Đóng lúc" hiện "Quên đóng"; nút "Xác nhận" ẩn với ca chưa đóng (`CaLamViec::xacNhan` đã từ chối "Ca chưa đóng"). Không chọn "Tổng quan" vì đó là số liệu bán, người duyệt không phải ai cũng xem được. Hệ quả có sẵn: người duyệt không thấy ca của chính mình ở đây (họ thấy ở màn bán), chủ thấy hết.

**Hợp đồng và quyền:** không thêm đường dẫn, không đổi quyền, không tệp thay đổi cơ sở dữ liệu, không bổ sung dữ liệu cũ. Phục hồi bằng cách quay lui phiên bản.

**Nguồn giao diện:** kỹ năng dự án `thiet-ke-chuc-nang` (đã đọc hướng dẫn); dùng lại thành phần Filament và bố cục đang có của ba màn, không gọi thêm kỹ năng thiết kế vì không tạo bố cục mới.

## Risks / Trade-offs

- **Ca quên đóng thì không trả hàng được** cho tới khi đóng ca và mở ca mới: tiền ra khỏi két phải vào ca hôm nay.
- **Đơn của ca quên đóng không hủy được nữa**, chỉ còn "Trả hàng" sau khi mở ca mới (đơn quá hạn trả thì không hoàn được trên phần mềm).
- **Phiếu thu vẫn lập được vào ca quên đóng** ở "Sổ quỹ": đây là thu khác của quản lý hoặc kế toán, không phải tiền bán. Cùng loại: tiền thu hộ tự gắn vào ca của người giao.
- **Thu ngân vắng mặt thì ca treo mãi** vì chỉ người mở mới đóng được. Chỉ chặn người đó; đóng hộ là việc khác (phiếu việc QUAY đã đề xuất).
- **Cửa hàng bán qua 0 giờ** phải đóng ca và mở ca mới sau 0 giờ.

## Open Questions

Không còn. Điều phối chốt: chặn hủy đơn thuộc ca quên đóng; phiếu thu chi giữ nguyên.

## Ghi nhận duyệt

Phiên điều phối (chủ ủy quyền ngày 28/12/2026) nhắn ngày 28/12/2026: "duyệt và chặn cả hủy đơn thuộc ca quên đóng (thu ngân đóng ca rồi dùng Trả hàng); câu báo nói rõ cách làm tiếp. Phiếu thu chi để nguyên".
