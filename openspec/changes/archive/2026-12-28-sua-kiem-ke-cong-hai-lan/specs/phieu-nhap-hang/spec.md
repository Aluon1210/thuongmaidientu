## ADDED Requirements

### Requirement: Hủy phiếu nhập bản nháp

Người được sửa phiếu nhập trong phạm vi MUST hủy được phiếu còn bản nháp. Phiếu đã hủy MUST NOT đổi tồn, sửa hay hoàn thành được. Phiếu chờ duyệt hoặc đã hoàn thành MUST NOT hủy được.

#### Scenario: Hủy phiếu lập thừa

- **WHEN** người lập bấm "Hủy phiếu" trên phiếu bản nháp và xác nhận
- **THEN** phiếu thành "Đã hủy", tồn và sổ kho không đổi

#### Scenario: Phiếu đã hoàn thành

- **WHEN** hủy phiếu đã hoàn thành
- **THEN** bị từ chối, tồn giữ nguyên
