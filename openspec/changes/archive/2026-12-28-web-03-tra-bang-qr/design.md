# Thiết kế

## Context

QUAY-16 đã có bảng `tien_ve`, đối chiếu theo mã `DH…`, đường dẫn báo tiền về. QUAY-15 sinh mã QR. `thanh_toan` ghi hoàn tiền là khoản âm.

## Decisions

- **Không đổi cấu trúc dữ liệu.** Trạng thái mới `cho_tra_tien`, `het_han` trong `don_hang.trang_thai`; hạn trả = `created_at` + 15 phút.
- **Một nơi quyết định**: `ChotDonChoTraTien::chot` khóa dòng đơn. Khoản về có `nhan_luc` không sau hạn và tổng đúng bằng đơn thì sang `cho_xac_nhan`; không thì quá hạn (từ giây sau hạn) sang `het_han`. Gọi từ sự kiện `TienDaVe`, lịch chạy mỗi phút và trang đơn của khách, nên chạy trùng vẫn một kết quả.
- **Khoản cần hoàn**: dòng `thanh_toan` `chuyen_khoan`, số âm, `cho_thanh_toan`, tạo trong giao dịch hủy. Duyệt thì sang `da_thanh_toan`, ghi người duyệt, lúc duyệt và mã giao dịch hoàn (không trùng).
- **Quyền**: trang hoàn tiền dùng lại `XuLy:TienVe` ở đơn vị gốc, cùng người đối chiếu tiền.
- **Giao diện khách** (kỹ năng `thiet-ke-chuc-nang`): hai nút chọn cách trả ngay trên nút đặt; trang đơn hiện QR, số tiền, tài khoản, nội dung, đồng hồ đếm ngược và tự làm mới mỗi 5 giây.
- **Cửa hàng**: đơn đã trả trước hiện "Đã trả trước", nút giao xong không nhắc thu tiền.

## Risks / Trade-offs

- Chưa nối ngân hàng (QĐ-13) → kế toán nhập tay; nhập sau hạn thì đơn đã hết hạn, khoản nằm ở danh sách chưa khớp.
- Không giữ hàng → hết hàng lúc tiền về thì văn phòng chuyển cửa hàng hoặc hủy để hoàn.

## Phê duyệt

Chủ nhắn ở phiên điều phối ngày 27/12/2026: "tự động cho tôi, không cần tôi duyệt".
