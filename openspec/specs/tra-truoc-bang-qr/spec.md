# tra-truoc-bang-qr Specification

## Purpose

Khách trả trước đơn đặt trên trang web bằng QR; cửa hàng chỉ nhận đơn khi tiền về đủ, đơn đã trả mà hủy thì phải hoàn.

## Requirements

### Requirement: Đơn chưa trả không tới cửa hàng
Đơn chọn trả bằng QR MUST ở trạng thái chờ trả tiền và MUST NOT hiện ở danh sách, trang chi tiết hay thông báo của cửa hàng cho tới khi tiền về đủ.

#### Scenario: Vừa đặt
- **WHEN** khách đặt đơn chọn trả bằng QR
- **THEN** cửa hàng không thấy đơn và không nhận thông báo

#### Scenario: Tiền về đủ
- **WHEN** tiền về đúng tổng đơn, nội dung có mã đơn, trong 15 phút
- **THEN** đơn chờ xác nhận, cửa hàng được báo

### Requirement: Hết hạn sau 15 phút cho một kết quả
Đơn chưa đủ tiền sau 15 phút MUST hết hiệu lực. Khoản tiền nhận đúng giây hết hạn MUST được tính là kịp. Khoản tiền nhận sau hạn MUST NOT làm đơn sống lại, và văn phòng MUST được báo.

#### Scenario: Đúng giây hết hạn
- **WHEN** tiền về đúng giây hết hạn, lịch hết hạn cũng chạy
- **THEN** đơn chờ xác nhận, không hết hạn

#### Scenario: Về muộn
- **WHEN** tiền về sau hạn
- **THEN** đơn hết hạn, khoản tiền nằm ở danh sách chưa khớp, văn phòng được báo

### Requirement: Đơn đã trả mà hủy phải hoàn
Hủy hoặc giao không thành một đơn đã trả trước MUST tạo đúng một khoản cần hoàn. Chỉ người có `XuLy:TienVe` ở đơn vị gốc MUST được đánh dấu đã hoàn, mỗi khoản một lần.

#### Scenario: Hủy đơn đã trả
- **WHEN** cửa hàng hoặc khách hủy đơn đã trả trước
- **THEN** có một khoản cần hoàn đúng số tiền đã trả
