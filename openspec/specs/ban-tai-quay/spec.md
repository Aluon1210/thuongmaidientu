# ban-tai-quay Specification

## Purpose

Quy định việc màn hình bán lấy mặt hàng, giá và số còn từ máy chủ cho cửa hàng đang làm việc.

## Requirements

### Requirement: Lấy hàng và giá tại quầy từ máy chủ
Người được bán MUST tìm được mặt hàng còn kinh doanh mà cửa hàng đang làm việc đã chọn bán, theo mã vạch, mã hàng hoặc tên, với giá và số còn hiện tại. Kết quả MUST NOT có giá vốn, và giá do trình duyệt gửi MUST NOT được dùng.

#### Scenario: Mã lạ
- **WHEN** quét mã không khớp mặt hàng nào bán được ở cửa hàng
- **THEN** có câu báo rõ, giỏ giữ nguyên

#### Scenario: Đọc lại giỏ
- **WHEN** giá đổi hoặc số còn ít hơn số trong giỏ
- **THEN** giỏ hiện giá mới và báo dòng vượt số còn

#### Scenario: Không được bán
- **WHEN** người không có quyền bán hoặc không làm ở cửa hàng đó
- **THEN** bị từ chối

### Requirement: Thu tiền mặt hoàn thành đơn tại quầy trong một giao dịch

Hệ thống MUST ghi đơn tại quầy hoàn thành, dòng đơn, trừ tồn, khoản tiền mặt gắn ca đang mở và hạn bảo hành trong một giao dịch. MUST từ chối khi chưa mở ca, thiếu tồn, giá đã đổi so với tổng thu ngân thấy, tiền khách đưa ít hơn tổng, hoặc người bán không có phân công ở cửa hàng.

#### Scenario: Bán thành công
- **WHEN** thu ngân đã mở ca bấm "Thu tiền" với tiền đủ
- **THEN** đơn hoàn thành, tồn giảm, tiền nằm trong ca, giỏ trống và màn hình hiện mã đơn cùng tiền thối

#### Scenario: Bị từ chối
- **WHEN** món cuối cùng vừa được máy khác bán
- **THEN** không ghi gì, giỏ giữ nguyên và hiện lý do

### Requirement: Hàng bảo hành bắt buộc số sê-ri và số điện thoại

Mỗi máy có bảo hành MUST là một dòng đơn có số sê-ri, và đơn MUST gắn khách theo số điện thoại đã chuẩn hóa.

#### Scenario: Thiếu sê-ri
- **WHEN** giỏ có máy bảo hành mà ô sê-ri trống
- **THEN** không ghi đơn và báo lỗi tại ô đó

### Requirement: Bấm thu tiền hai lần chỉ ra một đơn

Màn hình bán MUST NOT tạo hai đơn từ cùng một giỏ.

#### Scenario: Bấm lặp
- **WHEN** thu ngân bấm "Thu tiền" hai lần
- **THEN** chỉ có một đơn

### Requirement: Quyền bán tại quầy tách khỏi quyền xử lý đơn trực tuyến
Mở ca, màn hình bán và thu tiền MUST cần quyền `BanTaiQuay:DonHang` tại cửa hàng; quyền xử lý đơn trực tuyến MUST NOT đủ để làm các việc đó.

#### Scenario: Chỉ có quyền đơn trực tuyến
- **WHEN** người chỉ có quyền xử lý đơn trực tuyến mở màn hình bán hoặc gọi thu tiền
- **THEN** bị từ chối và không ghi gì

#### Scenario: Người tư vấn không thu tiền
- **WHEN** thu ngân chọn người bán là nhân viên được phân công ở cửa hàng nhưng không có quyền bán tại quầy
- **THEN** đơn ghi người đó là người bán

#### Scenario: Gỡ quyền đơn trực tuyến
- **WHEN** thu ngân còn quyền bán tại quầy nhưng không còn quyền xử lý đơn
- **THEN** vẫn mở ca và bán được

### Requirement: Giảm giá trên đơn tại quầy
Thu tiền MUST nhận giảm giá cả đơn theo % nguyên hoặc số tiền, từ 0 đến tiền hàng; máy chủ MUST tự tính tổng sau giảm và dùng nó cho đơn, thanh toán và tiền thối. Giảm vượt ngưỡng cấu hình MUST có lý do và MUST báo người có quyền duyệt của cửa hàng, trừ người bán, không có ai thì báo chủ.

#### Scenario: Đúng ngưỡng
- **WHEN** giảm đúng bằng ngưỡng 10% mà không ghi lý do
- **THEN** đơn được lưu và không có chuông

#### Scenario: Hơn ngưỡng một đồng
- **WHEN** giảm hơn 10% một đồng
- **THEN** không có lý do thì bị từ chối; có lý do thì đơn lưu và quản lý nhận một chuông

#### Scenario: Giảm ngoài khoảng
- **WHEN** giảm số âm hoặc hơn tiền hàng
- **THEN** bị từ chối và không ghi gì

#### Scenario: Gửi chuông lỗi
- **WHEN** gửi chuông thất bại
- **THEN** đơn vẫn được lưu

### Requirement: Hủy đơn tại quầy trong ca
Người mở ca MUST hủy được cả đơn tại quầy đã hoàn thành của ca đang mở, có lý do; hệ thống MUST trả tồn theo giá vốn đã xuất, ghi khoản tiền âm bằng số đã thu vào ca, xóa hạn bảo hành và báo người duyệt, trong một giao dịch cho phần ghi.

#### Scenario: Hủy đơn vừa bán
- **WHEN** hủy với lý do khi ca còn mở
- **THEN** tồn, tiền trong ca, doanh thu và lãi gộp trở về như trước khi bán

#### Scenario: Ca đã đóng
- **WHEN** hủy đơn của ca đã đóng
- **THEN** bị từ chối và câu báo chỉ sang trả hàng

#### Scenario: Không hợp lệ
- **WHEN** thiếu lý do, đơn đã hủy, đơn trực tuyến, đơn cửa hàng khác, ca của người khác hoặc không có quyền bán
- **THEN** bị từ chối và không ghi gì
