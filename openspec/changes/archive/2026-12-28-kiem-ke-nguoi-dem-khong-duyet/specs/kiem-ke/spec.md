## MODIFIED Requirements

### Requirement: Chênh lệch phải duyệt mới vào tồn

Phiếu có chênh lệch MUST chờ người có quyền duyệt; người lập và mọi người từng ghi số đếm trên phiếu (kể cả số đã bị người khác ghi tiếp, bỏ đếm hoặc bị từ chối) MUST NOT tự duyệt, tự từ chối, trừ chủ. Khi duyệt MUST cộng phần chênh lệch qua ghi kho chung, không ghi đè bằng số đếm, mỗi phiếu một lần. Không chênh lệch thì hoàn thành ngay.

#### Scenario: Bán khi chờ duyệt

- **WHEN** phiếu thiếu 1 đang chờ duyệt, cửa hàng bán 1, rồi quản lý duyệt
- **THEN** tồn giảm thêm đúng 1 và bằng tổng sổ kho

#### Scenario: Không đủ để trừ

- **WHEN** lúc duyệt tồn còn ít hơn số thiếu
- **THEN** báo lỗi nêu mặt hàng, không ghi gì, phiếu vẫn chờ duyệt

#### Scenario: Hàng thừa không có giá vốn

- **WHEN** đếm thừa một mặt hàng chưa từng có giá vốn ở đâu rồi gửi duyệt
- **THEN** bị từ chối, nêu mặt hàng

#### Scenario: Người đếm trước bấm duyệt

- **Trước đó** quản lý đếm một mặt hàng, sau đó thủ kho đếm tiếp mặt hàng đó và gửi
- **WHEN** quản lý đó bấm duyệt hoặc từ chối
- **THEN** bị từ chối, phiếu vẫn chờ duyệt và không nằm trong danh sách chờ của họ
