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

### Requirement: Hàng vào sổ sau lúc đếm thì phải đếm lại

Hệ thống MUST từ chối gửi và duyệt phiếu kiểm kê khi một mặt hàng đã đếm được cộng tồn ở đơn vị đó (phiếu nhập, nhận chuyển, tồn đầu kỳ) sau lúc đếm. Lỗi MUST nêu mặt hàng và chứng từ. Bán hàng và hàng trả từ đơn MUST NOT chặn. Quét cộng dồn MUST NOT làm mất việc chặn này.

#### Scenario: Nhập hàng giữa lúc đếm và lúc duyệt

- **Trước đó** mặt hàng đã đếm, sau đó một phiếu nhập hoặc phiếu nhận chuyển chứa nó được hoàn thành
- **WHEN** gửi hoặc duyệt phiếu kiểm kê
- **THEN** bị từ chối, tồn không đổi, lỗi nêu số phiếu

#### Scenario: Đếm lại

- **WHEN** xóa số đã đếm, đếm lại rồi gửi
- **THEN** gửi được, hàng chỉ được cộng một lần

#### Scenario: Nhập hàng sau khi đã duyệt

- **Trước đó** phiếu kiểm kê đã duyệt
- **WHEN** hoàn thành phiếu nhập
- **THEN** tồn cộng đúng số nhập
