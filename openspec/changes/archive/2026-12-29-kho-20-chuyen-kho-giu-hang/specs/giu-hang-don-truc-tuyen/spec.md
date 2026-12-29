# Đặc tả thay đổi

## ADDED Requirements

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
