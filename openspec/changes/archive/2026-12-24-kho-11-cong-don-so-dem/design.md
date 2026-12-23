# Thiết kế

Cả hai hàm dùng chung một phần ghi: khóa phiếu, khóa tồn, khóa dòng rồi mới đọc số đang có. Người đến sau chờ khóa phiếu và đọc số người trước vừa ghi.

- **`congSoDem`**: số mới = số đang có (trống là 0) + `$them`, `$them` từ 1 đến 1.000.000, tổng không quá 1.000.000. Không bớt được bằng hàm này; đếm lố thì sửa bằng `ghiSoDem`.
- **`ghiSoDem(..., ?array $soCu)`**: có `$soCu` thì mọi dòng sắp ghi phải khớp số đang lưu, một dòng lệch là không ghi dòng nào. Dòng thiếu trong `$soCu` coi như người dùng thấy "chưa đếm", để sót khóa không thành đè im lặng.

## Số hệ thống lúc đếm khi quét nhiều lần

Lấy lại ở lần quét cuối, như quy tắc cũ. Chụp 10, quét 5, bán 1, quét tiếp:

- Bán cái **chưa quét** (trường hợp thường): quét thêm 4, đếm 9, hệ thống 9, lệch 0.
- Bán cái **đã quét**: quét thêm 5, đếm 10, hệ thống 9, lệch thừa 1. Máy không biết cái nào bị bán; người duyệt từ chối để đếm lại.
