# chuyen-kho Specification

## Purpose

Quy định việc chuyển hàng giữa kho và cửa hàng bằng phiếu có duyệt và xác nhận nhận, sao cho tồn và giá vốn ở hai nơi luôn đúng.

## Requirements

### Requirement: Chuyển kho có duyệt và xác nhận nhận

Phiếu chuyển kho MUST đi theo nháp, chờ duyệt, đang chuyển, đã nhận. Duyệt MUST trừ tồn nơi gửi và chép giá vốn; nhận MUST cộng nơi nhận theo giá vốn đã chép, mỗi bước một lần. Người lập MUST NOT tự duyệt, trừ chủ.

#### Scenario: Chuyển từ kho về cửa hàng

- **WHEN** kho chuyển 3 cái, được duyệt rồi cửa hàng nhận
- **THEN** kho giảm 3, cửa hàng tăng 3 theo giá vốn lúc xuất, sổ kho có một dòng mỗi nơi

#### Scenario: Đang trên đường

- **WHEN** đã duyệt nhưng chưa nhận
- **THEN** số hàng đó không nằm trong tồn của nơi nào

### Requirement: Không xuất quá tồn

Duyệt MUST bị từ chối toàn bộ khi một dòng vượt tồn nơi gửi.

#### Scenario: Thiếu tồn

- **WHEN** duyệt phiếu chuyển nhiều hơn tồn
- **THEN** báo mặt hàng và số còn, không ghi gì, phiếu vẫn chờ duyệt

### Requirement: Đúng người ở đúng nơi

Chỉ người có nơi nhận trong phạm vi MUST nhận được hàng. Đang chuyển MUST NOT hủy được. Chuyển khác chuỗi MUST do người bao trùm cả hai nơi lập.

#### Scenario: Sai cửa hàng

- **WHEN** nhân viên cửa hàng khác bấm nhận
- **THEN** bị từ chối, tồn không đổi

### Requirement: Màn hình chuyển kho

Người có quyền MUST lập, gửi, duyệt, từ chối, nhận và hủy được phiếu chuyển kho trên trang quản trị, mỗi nút chỉ hiện với người được phép ở trạng thái phù hợp, và màn hình MUST NOT hiện giá vốn.

#### Scenario: Đi hết vòng đời

- **WHEN** người lập gửi, người duyệt duyệt, người ở nơi nhận bấm Nhận
- **THEN** tồn nơi gửi giảm khi duyệt, tồn nơi nhận tăng khi nhận

#### Scenario: Thiếu tồn

- **WHEN** duyệt phiếu có số lượng lớn hơn tồn nơi gửi
- **THEN** màn hình báo mặt hàng thiếu và phiếu vẫn chờ duyệt

#### Scenario: Phiếu đã đổi

- **WHEN** người duyệt bấm trên màn hình cũ
- **THEN** được báo xem lại phiếu, không có gì bị ghi
