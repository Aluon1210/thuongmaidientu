## MODIFIED Requirements

### Requirement: Đúng người ở đúng nơi

Chỉ người có nơi nhận trong phạm vi MUST nhận được hàng. Đang chuyển MUST NOT hủy được. Chuyển khác chuỗi MUST do người bao trùm cả hai nơi lập. Nơi gửi và nơi nhận MUST cùng một nước: phiếu chuyển giữa hai nước MUST bị từ chối ở máy chủ, kể cả khi người lập là chủ.

#### Scenario: Sai cửa hàng

- **WHEN** nhân viên cửa hàng khác bấm nhận
- **THEN** bị từ chối, tồn không đổi

#### Scenario: Chuyển từ kho Việt Nam sang kho Lào

- **WHEN** chủ lập phiếu chuyển từ kho chuỗi A ở Việt Nam sang kho ở Lào
- **THEN** hệ thống báo không chuyển kho giữa hai nước và không lưu phiếu

#### Scenario: Ô chọn nơi nhận

- **WHEN** người lập chọn nơi nhận cho phiếu của kho ở Việt Nam
- **THEN** danh sách chỉ có đơn vị ở Việt Nam
