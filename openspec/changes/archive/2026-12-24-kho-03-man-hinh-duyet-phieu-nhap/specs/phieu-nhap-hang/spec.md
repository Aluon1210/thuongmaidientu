## ADDED Requirements

### Requirement: Duyệt và từ chối trên màn hình

Trang xem phiếu chờ duyệt MUST có nút "Duyệt" và "Từ chối" cho người được duyệt, ẩn với người khác. Hai nút MUST chỉ tác động lên đúng bản phiếu người đó đang xem.

#### Scenario: Người lập không được duyệt

- **WHEN** người lập, không phải chủ, mở phiếu chờ duyệt của mình
- **THEN** không thấy nút "Duyệt" và "Từ chối"

#### Scenario: Phiếu đổi sau khi mở trang

- **WHEN** phiếu bị người khác xử lý hoặc sửa rồi gửi lại, sau đó bấm "Duyệt" trên trang cũ
- **THEN** màn hình báo phiếu đã đổi, kho không tăng

### Requirement: Người lập biết phiếu đang ở đâu

Màn hình MUST nói đúng kết quả của "Hoàn thành" và MUST hiện lý do, người, giờ từ chối trên phiếu bị trả về bản nháp.

#### Scenario: Hoàn thành phiếu vượt hạn mức

- **WHEN** bấm "Hoàn thành" phiếu có tổng vượt hạn mức
- **THEN** câu xác nhận và thông báo nói phiếu chờ duyệt, hàng chưa vào kho

#### Scenario: Mở lại phiếu bị từ chối

- **WHEN** mở phiếu vừa bị từ chối
- **THEN** thấy lý do, người và giờ từ chối
