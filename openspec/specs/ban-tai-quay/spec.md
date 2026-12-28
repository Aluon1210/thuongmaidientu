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

### Requirement: Dùng điểm trả tiền tại quầy

Hộp thu tiền MUST cho khách quen dùng điểm trừ vào số phải trả sau giảm giá. Máy chủ MUST trừ điểm trong cùng giao dịch bán, MUST từ chối khi số điểm không hợp lệ hoặc số phải trả khác số thu ngân đang thấy, và khi từ chối MUST NOT ghi đơn hay dòng điểm. Tiền thu, tiền vào ca và điểm tích mới MUST tính trên số sau trừ điểm.

#### Scenario: Khách dùng một phần điểm

- **Trước đó** khách có 500 điểm, mỗi điểm 100đ, giỏ 200.000đ
- **WHEN** thu ngân nhập 300 điểm và thu tiền
- **THEN** đơn có tiền trừ điểm 30.000đ, khách trả 170.000đ, khách còn 200 điểm cộng điểm tích của 170.000đ

#### Scenario: Chủ vừa đổi mức điểm

- **Trước đó** màn hình đang hiện số phải trả theo mức cũ
- **WHEN** mức điểm đổi rồi thu ngân bấm thu tiền
- **THEN** máy chủ từ chối, không ghi đơn, điểm của khách giữ nguyên

### Requirement: Trả một đơn tại quầy bằng nhiều cách

Máy chủ MUST nhận nhiều khoản trả (tiền mặt, chuyển khoản, thẻ, ví) và ghi mỗi khoản một dòng gắn ca; tổng ghi MUST bằng số phải trả sau giảm giá và trừ điểm. Chỉ tiền mặt MUST được đưa dư. Tiền trong két MUST chỉ tính tiền mặt và thu hộ. Hủy đơn MUST hoàn mỗi khoản đúng hình thức đã thu.

#### Scenario: Một phần tiền mặt, một phần thẻ

- **Trước đó** đơn phải trả 500.000đ
- **WHEN** thu 200.000đ tiền mặt và 300.000đ thẻ
- **THEN** có hai dòng thanh toán và tiền trong két chỉ tăng 200.000đ

#### Scenario: Lệch một đồng

- **WHEN** các khoản cộng lại thiếu hoặc thẻ dư 1đ
- **THEN** máy chủ từ chối, không ghi gì

### Requirement: Đổi và trả hàng tại quầy
Hệ thống SHALL cho thu ngân đang mở ca tại đúng cửa hàng đã bán trả hàng của đơn tại quầy trong 7 ngày, ghi thành một đơn âm trỏ đơn gốc, cộng lại tồn và hoàn tiền từ ca đang mở. Số được trả SHALL không quá số đã mua trừ số đã trả.

#### Scenario: Trả quá số còn lại
- **WHEN** đơn mua 3, đã trả 2 và yêu cầu trả thêm 2
- **THEN** hệ thống từ chối, không đổi tồn hay tiền

#### Scenario: Quá hạn hoặc khác cửa hàng
- **WHEN** đơn đã mua quá 7 ngày, hoặc bán ở cửa hàng khác
- **THEN** hệ thống từ chối

### Requirement: Số tiền và hình thức hoàn
Tiền hoàn SHALL chia theo tỷ lệ trên số thực thu, trả hết thì tổng hoàn bằng đúng số đã thu; mỗi hình thức SHALL không hoàn quá số đã thu. Hệ thống SHALL NOT tự cộng hay trừ điểm.

#### Scenario: Đơn giảm giá trả hết nhiều lần
- **WHEN** đơn giảm 10% được trả từng món cho tới hết
- **THEN** tổng tiền hoàn bằng đúng số đã thu

### Requirement: Đơn đã trả hàng không hủy được
Hệ thống SHALL NOT cho hủy đơn đã có đơn trả, và SHALL NOT cho hủy hay trả tiếp một đơn trả.

#### Scenario: Hủy đơn đã trả một phần
- **WHEN** thu ngân hủy đơn đã có đơn trả
- **THEN** hệ thống từ chối

### Requirement: Chỉ hoàn tiền thu hộ đã vào ca
Hệ thống MUST NOT cho trả hàng và hoàn tiền mặt đơn web trả khi nhận khi khoản thu hộ của đơn chưa được nhận vào ca nào. Câu từ chối MUST nói rõ phải nhận tiền thu hộ vào ca trước. Đơn trả hết mà số hoàn bằng 0 không bị chặn.

#### Scenario: Người giao chưa nộp tiền
- **Trước đó** đơn thu hộ đã giao xong, người giao không có ca mở và chưa ai nhận khoản thu hộ vào ca
- **WHEN** thu ngân xem trước hoặc bấm trả hàng
- **THEN** bị từ chối với câu hướng dẫn nhận tiền thu hộ vào ca
- **Và** không có đơn trả, tồn và tiền trong ca không đổi

#### Scenario: Đã nhận tiền thu hộ vào ca
- **Trước đó** khoản thu hộ đã vào ca, do người giao đang mở ca lúc giao hoặc thu ngân đã nhận
- **WHEN** thu ngân trả hàng
- **THEN** trả được, ca ghi khoản tiền mặt âm như trước

### Requirement: Hủy khoản hoàn tiền mặt phải có lý do
Hệ thống MUST từ chối ở máy chủ việc hủy khoản hoàn tiền mặt khi lý do để trống, chỉ có khoảng trắng hoặc dài hơn 255 ký tự. Lý do hợp lệ MUST được lưu vào nhật ký hoạt động cùng người hủy và khoản bị hủy. Mỗi khoản chỉ hủy được một lần.

#### Scenario: Thiếu lý do
- **WHEN** người duyệt hủy khoản mà không nhập lý do
- **THEN** bị từ chối, khoản giữ nguyên trạng thái và không ghi nhật ký

#### Scenario: Có lý do
- **WHEN** người duyệt hủy khoản với lý do hợp lệ
- **THEN** khoản thành đã hủy, nhật ký có đúng lý do đó

#### Scenario: Bấm hủy hai lần
- **WHEN** gửi yêu cầu hủy lần thứ hai cho khoản đã hủy
- **THEN** bị từ chối, nhật ký chỉ có một bản ghi hủy
