## ADDED Requirements

### Requirement: Ca mở từ ngày trước không bán được
Ca có ngày mở (theo giờ `Asia/Ho_Chi_Minh`) trước hôm nay MUST NOT ghi đơn bán mới, nhận xác nhận tiền chuyển khoản mới, gửi yêu cầu giảm giá, hoàn tiền trả hàng hay hủy đơn của ca đó; máy chủ MUST từ chối kể cả khi gọi không qua màn hình. Nhận tiền thu hộ MUST giữ nguyên như ca trong ngày.

#### Scenario: Ca hôm nay
- **WHEN** thu ngân mở ca hôm nay rồi bán
- **THEN** đơn được ghi

#### Scenario: Ca hôm trước
- **Trước đó** ca mở hôm qua chưa đóng
- **WHEN** thu ngân bấm thu tiền, hoặc yêu cầu bán được gửi thẳng tới máy chủ
- **THEN** bị từ chối với câu "Ca mở từ ngày dd/mm chưa đóng. Đóng ca cũ rồi mở ca mới để bán tiếp.", không có đơn, khoản thu hay thay đổi tồn

#### Scenario: Trả hàng trên ca hôm trước
- **Trước đó** ca mở hôm qua chưa đóng
- **WHEN** thu ngân xem trước hoặc xác nhận trả hàng
- **THEN** bị từ chối, không có đơn trả, khoản hoàn hay thay đổi tồn

#### Scenario: Hủy đơn của ca hôm trước
- **Trước đó** đơn bán trong ca mở hôm qua, ca chưa đóng
- **WHEN** thu ngân hủy đơn
- **THEN** bị từ chối, được chỉ đóng ca cũ, mở ca mới rồi dùng "Trả hàng"; đơn, tiền và tồn giữ nguyên

#### Scenario: Qua nửa đêm
- **Trước đó** ca mở lúc 22 giờ, đã bán được
- **WHEN** bán tiếp sau 0 giờ
- **THEN** bị từ chối

#### Scenario: Đóng ca cũ rồi mở ca mới
- **WHEN** thu ngân đếm két, đóng ca cũ, mở ca mới rồi bán
- **THEN** ca cũ chờ quản lý xác nhận, đơn mới ghi vào ca mới

### Requirement: Màn hình nhắc đóng ca cũ
Khi ca đang mở là ca của ngày trước, màn "Bán hàng" MUST hiện câu nhắc kèm ngày mở và nút sang "Ca làm", và MUST NOT hiện hộp thu tiền. Màn "Ca làm" MUST hiện cùng câu nhắc và vẫn cho đếm két, đóng ca.

#### Scenario: Vào màn bán với ca cũ
- **WHEN** thu ngân mở màn "Bán hàng" khi ca hôm qua chưa đóng
- **THEN** thấy câu nhắc, nút "Đóng ca cũ", không có nút "Thu tiền"; giỏ đang có vẫn còn

### Requirement: Người duyệt thấy ca quên đóng
Danh sách "Ca chờ xác nhận" MUST liệt kê thêm ca chưa đóng mở từ ngày trước, trong cùng phạm vi đơn vị với ca chờ xác nhận, đánh dấu là quên đóng. Ca quên đóng MUST NOT xác nhận được. Ca mở hôm nay MUST NOT hiện.

#### Scenario: Quản lý cửa hàng xem danh sách
- **WHEN** cửa hàng có một ca hôm qua chưa đóng và một ca đang mở hôm nay
- **THEN** quản lý cửa hàng thấy ca hôm qua ghi "Quên đóng", không có nút xác nhận, không thấy ca hôm nay

#### Scenario: Quản lý cửa hàng khác
- **WHEN** quản lý cửa hàng khác mở danh sách
- **THEN** không thấy ca quên đóng đó
