## ADDED Requirements

### Requirement: Quét hộ bằng điện thoại qua mã ghép nối
Người đứng quầy MUST tạo được mã ghép nối cho giỏ đang mở trên màn "Bán hàng". Nhân viên có quyền bán tại quầy, đang làm việc ở đúng cửa hàng đó, MUST thêm được hàng vào giỏ ấy bằng điện thoại qua mã ghép, với cùng phần kiểm tra như quét trên máy tính. Mã ghép MUST NOT dùng được sau khi bị ngừng, khi người đứng quầy không còn ca mở ở cửa hàng đó, hoặc sau 8 giờ. Điện thoại MUST NOT thu tiền hay đổi người bán của đơn.

#### Scenario: Quét hộ thành công
- **Trước đó** người đứng quầy có ca mở ở cửa hàng A và đã bấm "Quét bằng điện thoại"
- **WHEN** nhân viên khác làm ở cửa hàng A quét mã ghép rồi quét mã vạch một mặt hàng bán được
- **THEN** mặt hàng vào giỏ của quầy, điện thoại báo "Đã thêm"
- **Và** giỏ trên máy tính hiện mặt hàng đó kèm tên người quét

#### Scenario: Khác cửa hàng
- **WHEN** nhân viên đang làm ở cửa hàng B dùng mã ghép của cửa hàng A
- **THEN** bị từ chối, giỏ của quầy giữ nguyên

#### Scenario: Không có quyền bán
- **WHEN** người không có quyền bán tại quầy mở trang quét hộ
- **THEN** bị từ chối

#### Scenario: Mã đã ngừng hoặc hết ca
- **WHEN** người đứng quầy đã bấm "Ngừng" hoặc đã đóng ca, rồi điện thoại quét thêm
- **THEN** điện thoại báo mã ghép hết hiệu lực, giỏ giữ nguyên

#### Scenario: Mã sản phẩm lạ hoặc vượt giới hạn
- **WHEN** điện thoại quét mã không khớp mặt hàng nào, hoặc hàng đã hết, hoặc giỏ đã đủ số dòng tối đa
- **THEN** điện thoại báo "Chưa thêm" kèm lý do, giỏ giữ nguyên

#### Scenario: Máy tính và điện thoại cùng ghi
- **WHEN** máy tính và điện thoại thêm hàng vào cùng giỏ gần như cùng lúc
- **THEN** giỏ giữ đủ cả hai món
