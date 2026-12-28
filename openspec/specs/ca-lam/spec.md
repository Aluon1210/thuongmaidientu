# ca-lam Specification

## Purpose

Quy định việc mở ca, đóng ca tại quầy và điều kiện phải có ca đang mở mới được bán.

## Requirements

### Requirement: Mở và đóng ca
Người có quyền bán MUST mở được ca với tiền đầu ca (số nguyên từ 0) tại cửa hàng đang làm việc, và đóng ca của chính mình để lưu giờ đóng. Mỗi người MUST chỉ có một ca đang mở.

#### Scenario: Mở rồi đóng
- **WHEN** thu ngân A01 mở ca với tiền đầu ca rồi đóng
- **THEN** ca lưu cửa hàng, người, tiền đầu ca, giờ mở, giờ đóng; mở được ca mới

#### Scenario: Mở hai ca
- **WHEN** người đang có ca mở lại mở ca, kể cả từ máy khác hay cửa hàng khác
- **THEN** bị từ chối, vẫn một ca đang mở

#### Scenario: Cửa hàng không được phân công hoặc không có quyền
- **WHEN** người không có phân công ở cửa hàng, hoặc vai trò không được bán, mở ca ở đó
- **THEN** bị từ chối

### Requirement: Chỉ bán khi đã mở ca
Việc bán tại quầy MUST bị chặn khi người bán chưa mở ca, hoặc ca đang mở thuộc cửa hàng khác.

#### Scenario: Chưa mở ca
- **WHEN** người chưa mở ca yêu cầu bán
- **THEN** bị từ chối với lời nhắc mở ca

### Requirement: Màn hình mở và đóng ca
Trang quản trị MUST cho người được bán hàng mở ca với tiền đầu ca tại cửa hàng đang làm, và đóng ca của mình sau khi được hỏi lại. Ca mở ở cửa hàng khác MUST hiện tên cửa hàng, giờ mở và đóng được. Đơn vị không phải cửa hàng MUST NOT có chỗ mở ca. Người không có quyền MUST bị từ chối.

#### Scenario: Mở rồi đóng ca
- **WHEN** thu ngân gõ tiền đầu ca, mở ca, rồi bấm đóng và xác nhận
- **THEN** ca có giờ mở, tiền đầu ca và giờ đóng

#### Scenario: Ca ở cửa hàng khác
- **WHEN** đang có ca mở ở cửa hàng A01 mà chuyển sang làm ở A02
- **THEN** trang nói ca đang mở ở A01 và cho đóng

### Requirement: Đếm két khi đóng ca
Đóng ca MUST nhận số tiền đếm được (số nguyên từ 0) và lưu số tiền dự kiến bằng tiền đầu ca cộng mọi khoản tiền mặt và thu hộ đã gắn ca. Ca không có số đếm MUST hiện "chưa đếm", không coi là 0.

#### Scenario: Thiếu tiền
- **WHEN** đầu ca 1.000.000đ, thu tiền mặt 3.000.000đ, đếm được 3.950.000đ
- **THEN** ca lưu dự kiến 4.000.000đ, hiện thiếu 50.000đ và chờ xác nhận

### Requirement: Quản lý xác nhận ca
Người duyệt được theo quy tắc duyệt chung MUST xác nhận được ca đã đóng trong phạm vi của mình, mỗi ca một lần. Người của ca MUST NOT tự xác nhận, trừ chủ. Danh sách MUST NOT hiện ca ngoài phạm vi.

#### Scenario: Quản lý cửa hàng khác
- **WHEN** quản lý cửa hàng khác mở danh sách hoặc yêu cầu xác nhận ca
- **THEN** không thấy ca và bị từ chối

#### Scenario: Xác nhận hai lần
- **WHEN** hai quản lý xác nhận cùng một ca cùng lúc
- **THEN** một người được, người kia bị báo ca đã xác nhận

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
