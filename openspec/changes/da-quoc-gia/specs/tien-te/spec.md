## Purpose

Bảo đảm mỗi số tiền gắn với đúng tiền tệ của nước nơi lập chứng từ, hiện rõ ký hiệu, và không bao giờ bị cộng lẫn đồng với kíp.

## ADDED Requirements

### Requirement: Tiền tệ của chứng từ là tiền tệ của nước

Mọi số tiền trên chứng từ (đơn bán, đơn trả, phiếu nhập, phiếu chi, ca làm, thanh toán, hoa hồng, chỉ tiêu, giá vốn trong sổ kho) MUST tính bằng tiền tệ của nước chứa đơn vị lập chứng từ: Việt Nam là đồng (VND), Lào là kíp (LAK). Số tiền MUST là số nguyên, không có phần lẻ.

#### Scenario: Đơn ở cửa hàng Lào

- **WHEN** cửa hàng ở Lào bán một món giá 250.000 kíp
- **THEN** đơn ghi 250.000 và được hiểu là kíp

#### Scenario: Chứng từ cũ sau khi có nước

- **Trước đó** đơn cũ của cửa hàng A01 ghi 150.000
- **WHEN** A01 đã được đưa vào nước Việt Nam
- **THEN** đơn vẫn là 150.000 đồng

### Requirement: Hiện số tiền kèm ký hiệu tiền tệ

Mọi chỗ hiện số tiền cho người dùng (màn hình, hóa đơn in, thư gửi khách, tệp xuất) MUST hiện kèm ký hiệu tiền tệ của chứng từ: "₫" cho đồng, "₭" cho kíp, dùng dấu chấm phân cách hàng nghìn như hiện nay.

#### Scenario: Hóa đơn in ở Lào

- **WHEN** thu ngân ở Lào in hóa đơn đơn 1.250.000 kíp
- **THEN** hóa đơn ghi "1.250.000 ₭"

#### Scenario: Hóa đơn in ở Việt Nam

- **WHEN** thu ngân ở Việt Nam in hóa đơn đơn 1.250.000 đồng
- **THEN** hóa đơn ghi "1.250.000 ₫"

### Requirement: Không cộng lẫn tiền tệ

Mọi tổng, trung bình hay xếp hạng theo tiền (bảng tổng quan, xếp hạng cửa hàng, báo cáo bán hàng, công nợ, giá trị tồn, chia chỉ tiêu) MUST chỉ tính chứng từ của một nước. Hệ thống MUST NOT quy đổi tỷ giá.

#### Scenario: Chủ xem doanh thu

- **Trước đó** tháng này Việt Nam bán 100.000.000 đồng, Lào bán 50.000.000 kíp
- **WHEN** chủ mở bảng tổng quan, đang chọn Việt Nam
- **THEN** doanh thu là 100.000.000 ₫, không gồm số của Lào

#### Scenario: Xếp hạng cửa hàng

- **WHEN** chủ mở xếp hạng cửa hàng
- **THEN** bảng chỉ có cửa hàng của nước đang chọn

### Requirement: Chọn nước ở màn hình tính tiền

Người có phạm vi gồm từ hai nước trở lên MUST chọn một nước trên mỗi màn hình tính tổng tiền. Lựa chọn mặc định là nước đầu tiên theo thứ tự hệ thống. Người chỉ có phạm vi trong một nước MUST NOT thấy ô chọn nước.

#### Scenario: Chủ đổi sang Lào

- **WHEN** chủ chọn Lào ở bảng tổng quan
- **THEN** mọi ô tiền đổi sang số của Lào, hiện "₭"

#### Scenario: Quản lý chuỗi

- **WHEN** quản lý chuỗi A ở Việt Nam mở bảng tổng quan
- **THEN** không có ô chọn nước, số liệu là của chuỗi A

#### Scenario: Gửi thẳng nước ngoài phạm vi

- **WHEN** giám đốc nước Lào gửi yêu cầu xem số liệu của Việt Nam
- **THEN** hệ thống MUST NOT trả số liệu của Việt Nam
