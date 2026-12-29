# giu-hang-don-truc-tuyen Specification

## Purpose

Đơn trực tuyến khách đã đặt được thì cửa hàng xác nhận được: hàng của đơn đang chờ không bị bán cho người khác.

## Requirements

### Requirement: Đơn trực tuyến chờ xác nhận giữ hàng
Hệ thống MUST tính số còn bán được của một mặt hàng ở một cửa hàng bằng tồn trừ tổng số lượng trong các đơn trực tuyến chờ xác nhận của cửa hàng đó. Giữ hàng MUST NOT đổi tồn hay sổ kho.

#### Scenario: Đơn hủy thì hết giữ
- **WHEN** một đơn đang chờ xác nhận bị hủy
- **THEN** số còn bán được tăng lại đúng số lượng của đơn
- **Và** tồn và sổ kho không đổi

#### Scenario: Xác nhận chỉ trừ tồn một lần
- **WHEN** cửa hàng xác nhận đơn đang giữ hàng
- **THEN** tồn giảm đúng số lượng của đơn, một lần
- **Và** đơn không còn giữ hàng, và không bị chính số mình giữ chặn lại

### Requirement: Quầy không bán hàng đang giữ
Quầy bán MUST chỉ cho bán tối đa số còn bán được, và MUST nói rõ số đang giữ khi từ chối.

#### Scenario: Hàng đã giữ hết
- **Trước đó** cửa hàng còn 2 và một đơn trực tuyến chờ xác nhận giữ 2
- **WHEN** thu ngân quét mặt hàng đó hoặc thu tiền giỏ có món đó
- **THEN** quầy từ chối và báo 2 đang giữ cho đơn trực tuyến

#### Scenario: Giữ một phần
- **Trước đó** còn 2 và đơn chờ giữ 1
- **WHEN** thu ngân bán 2
- **THEN** quầy báo chỉ còn 1, 1 đang giữ cho đơn trực tuyến

### Requirement: Chọn cửa hàng theo số còn bán được
Khi đặt hàng, chuyển đơn và cửa hàng từ chối đơn, hệ thống MUST chỉ xếp đơn vào cửa hàng có số còn bán được đủ cho cả đơn.

#### Scenario: Cửa hàng gần đã bị giữ hết
- **WHEN** khách đặt món mà cửa hàng gần nhất đã bị giữ hết
- **THEN** đơn xếp vào cửa hàng kế tiếp còn đủ, hoặc khách được báo không cửa hàng nào có đủ

### Requirement: Màn hình hiện còn hàng theo số còn bán được
Trang web và trang tra cứu còn hàng MUST coi mặt hàng đã bị giữ hết ở một cửa hàng là hết ở cửa hàng đó.

#### Scenario: Tra cứu còn hàng
- **WHEN** nhân viên tra một mặt hàng mà một cửa hàng có tồn 2, đang giữ 2
- **THEN** cửa hàng đó không nằm trong danh sách còn hàng

#### Scenario: Người xử lý đơn xem món
- **WHEN** quản lý mở đơn đang chờ xác nhận mà đơn khác đang giữ cùng món
- **THEN** dòng món hiện tồn tại cửa hàng kèm số giữ cho đơn khác

### Requirement: Chuyển kho không xuất hàng đang giữ
Duyệt phiếu chuyển kho MUST chỉ xuất được tối đa số còn bán được của nơi gửi. Khi từ chối MUST nói rõ số còn bán được và số đang giữ, và MUST NOT đổi tồn, sổ kho hay trạng thái phiếu.

#### Scenario: Chuyển lấn vào hàng đang giữ
- **Trước đó** cửa hàng còn 3 và đơn trực tuyến chờ xác nhận giữ 2
- **WHEN** duyệt phiếu chuyển 2
- **THEN** phiếu bị từ chối: chỉ còn 1, 2 đang giữ cho đơn trực tuyến, không xuất được 2
- **Và** tồn, sổ kho và trạng thái phiếu không đổi

#### Scenario: Chuyển trong phần còn bán được
- **Trước đó** cửa hàng còn 3 và đơn chờ giữ 2
- **WHEN** duyệt phiếu chuyển 1
- **THEN** phiếu sang đang chuyển và tồn còn 2

### Requirement: Kiểm kê cảnh báo khi tồn thấp hơn số đang giữ
Duyệt phiếu kiểm kê MUST ghi số đếm thật, không chặn vì hàng đang giữ. Khi tồn của mặt hàng lệch sau kiểm kê nhỏ hơn số đang giữ, hệ thống MUST cảnh báo người duyệt kèm tên hàng, tồn và số giữ.

#### Scenario: Đếm ít hơn số đang giữ
- **Trước đó** cửa hàng còn 3 và đơn chờ giữ 2
- **WHEN** duyệt phiếu kiểm kê đếm được 1
- **THEN** phiếu hoàn thành, tồn bằng 1
- **Và** người duyệt thấy cảnh báo tồn 1 nhỏ hơn số đang giữ 2

#### Scenario: Còn đủ cho đơn
- **WHEN** duyệt phiếu kiểm kê mà tồn sau kiểm kê không nhỏ hơn số đang giữ
- **THEN** không có cảnh báo
