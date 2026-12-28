# Thiết kế

## Context

Khảo sát (tìm văn bản và đọc mã, kho chưa có chỉ mục CodeGraph):

- `TraHang::lap` → `khoanHoan` là chỗ chung của `xem` (xem trước ở `DoiTraHang`) và `tra`. Đơn web trả khi nhận đi nhánh `GhiThanhToan::taiQuay`, chi tiền mặt ngay, chỉ kiểm tổng đã thu; khoản `thu_ho` `da_thanh_toan` được tính là đã thu dù `ca_lam_id` còn trống.
- `ca_lam_id` của khoản `thu_ho` chỉ được điền bởi `daThuHo` (người giao đang mở ca) hoặc `nhanThuHo` (QUAY-13), và không bị xóa lại.
- `HoanTienMat::duyet` là điểm vào duy nhất của hủy khoản; nơi gọi: `HoanTienMatQuay` và kiểm thử. `GhiThanhToan::huyHoanMat` đã đặt điều kiện trạng thái trong câu cập nhật.

## Goals / Non-Goals

**Goals:** hai yêu cầu trong đặc tả thay đổi.

**Non-Goals:** đổi cách nhận tiền thu hộ; cho trả hàng trước rồi treo khoản hoàn; thêm cột lưu lý do; đổi quyền.

## Decisions

- **Kiểm ở `khoanHoan`**, ngay trên các dòng `thanh_toan` đã đọc có khóa, chỉ thêm cột `ca_lam_id`. Một chỗ chặn cả xem trước lẫn ghi thật. `ca_lam_id` chỉ đổi từ trống sang có giá trị nên không có đua ngược chiều. Phương án chặn ở giao diện bị bỏ vì không bảo vệ máy chủ.
- **Từ chối cả lần trả hàng**, không treo khoản hoàn chờ tiền vào: đơn thu hộ chỉ có cách hoàn tiền mặt ngay, treo khoản sẽ thêm trạng thái và một bước duyệt mà thẻ không yêu cầu. Khách chờ tại quầy tới khi thu ngân nhận tiền.
- **Đã vào ca là đủ**, ca đó còn mở hay đã đóng đều được.
- **Lý do chỉ lưu vào nhật ký hoạt động** (`ly_do` trong thuộc tính của sự kiện `huy_hoan_tien_mat`), đúng yêu cầu thẻ, không sửa cấu trúc dữ liệu. Kiểm lý do sau kiểm quyền, trước khi ghi.

## Giao diện

Theo `thiet-ke-chuc-nang` (đọc tệp kỹ năng). Căn cứ là mẫu "Hủy đơn" đang chạy ở `DonTrongCa`: hộp xác nhận thêm ô `Textarea` "Lý do hủy" bắt buộc, tối đa 255 ký tự. Lỗi trả hàng hiện ở dòng trạng thái sẵn có của trang "Đổi trả hàng". Không thêm thành phần mới.

## Risks / Trade-offs

- [Đơn cũ có khoản thu hộ chưa vào ca] → vẫn nhận được ở mục "Ca làm", rồi trả bình thường.
- [Người giao chưa đưa tiền mà thu ngân vẫn bấm nhận] → ngoài phạm vi; ca đếm két khi đóng sẽ lệch và lộ ra.

## Duyệt

Chủ cho làm không cần hỏi duyệt; phiên điều phối giao thẻ ngày 28/12/2026 kèm câu "tự duyệt hồ sơ". Phiên thực hiện tự duyệt theo đó.

## Kiểm chứng (28/12/2026)

- `php artisan test --filter='TraHang|HoanTien|NhanThuHo|CaLam|DemKet|QuenDongCa|HoaDonDieuChinh|SoLieuQuay|ThuHoiDiem|TinhHoaHong|MaTranQuyen'` trên SQLite: 77 bài, 75 đạt, 2 bỏ qua.
- Pint trên tệp đã sửa và PHPStan trên ba tệp trong `app/`: đạt.
- Chưa kiểm: thao tác trên trình duyệt thật (cơ sở dữ liệu dùng chung, không tạo dữ liệu tay); kiểm thử cùng lúc trên MariaDB; trọn bộ (phiên điều phối chạy khi gộp).
- Chờ một phiên khác rà trước khi gộp, rồi mới lưu trữ hồ sơ.
