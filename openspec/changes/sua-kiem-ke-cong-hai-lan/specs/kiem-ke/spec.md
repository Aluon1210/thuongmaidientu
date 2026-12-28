## ADDED Requirements

### Requirement: Hàng chưa vào sổ thì chưa kiểm kê

Hệ thống MUST từ chối ghi số đếm, gửi và duyệt phiếu kiểm kê khi một mặt hàng đã đếm còn nằm trên phiếu nhập bản nháp hoặc chờ duyệt của đơn vị đó, hoặc trên phiếu chuyển đang chuyển đến đơn vị đó. Lỗi MUST nêu mặt hàng và phiếu đang chặn. Mặt hàng không nằm trên các phiếu đó MUST đếm được bình thường.

#### Scenario: Còn phiếu nhập dở

- **Trước đó** đơn vị có phiếu nhập bản nháp chứa một mặt hàng
- **WHEN** người đếm ghi số đếm cho mặt hàng đó
- **THEN** bị từ chối, lỗi nêu số phiếu nhập, không số nào được ghi

#### Scenario: Phiếu lập sau khi đã đếm

- **Trước đó** mặt hàng đã có số đếm, sau đó mới lập phiếu nhập chứa nó
- **WHEN** gửi hoặc duyệt phiếu kiểm kê
- **THEN** bị từ chối, tồn không đổi

#### Scenario: Hàng chuyển đến chưa nhận

- **Trước đó** có phiếu chuyển đang chuyển đến đơn vị
- **WHEN** đếm mặt hàng trên phiếu đó
- **THEN** bị từ chối cho đến khi đơn vị nhận hàng

#### Scenario: Xong phiếu rồi đếm

- **WHEN** hoàn thành phiếu nhập rồi đếm đúng số thực có, gửi phiếu kiểm kê
- **THEN** tồn bằng số thực có, hàng chỉ được cộng một lần
