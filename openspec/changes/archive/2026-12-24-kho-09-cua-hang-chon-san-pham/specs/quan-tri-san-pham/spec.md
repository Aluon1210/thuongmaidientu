## MODIFIED Requirements

### Requirement: Tồn đầu kỳ nhập một lần

Chủ MUST nhập được số lượng và giá vốn ban đầu cho từng biến thể tại một cửa hàng hoặc kho. Hệ thống MUST ghi phiếu kiểm kê, dòng tồn và sổ kho trong một giao dịch cơ sở dữ liệu, và MUST NOT cho nhập khi cặp đơn vị và biến thể đã có dòng sổ kho. Dòng tồn bằng 0 chưa có sổ kho MUST NOT chặn việc nhập.

#### Scenario: Nhập lần đầu

- **WHEN** chủ nhập 5 cái biến thể A tại cửa hàng A01
- **THEN** A01 có tồn 5, sổ kho có dòng tăng 5 trỏ về phiếu kiểm kê

#### Scenario: Chọn sản phẩm rồi mới nhập

- **Trước đó** A01 đã chọn biến thể A, tồn 0, chưa có dòng sổ kho
- **WHEN** chủ nhập 5 cái tồn đầu kỳ
- **THEN** A01 có tồn 5 trên chính dòng tồn đó

#### Scenario: Nhập lại

- **Trước đó** A01 đã có dòng sổ kho của biến thể A
- **WHEN** chủ nhập tồn đầu kỳ cho cặp đó
- **THEN** hệ thống không cho nhập và không đổi số tồn
