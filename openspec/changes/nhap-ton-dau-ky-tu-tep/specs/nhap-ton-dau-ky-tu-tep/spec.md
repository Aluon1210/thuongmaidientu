## ADDED Requirements

### Requirement: Nhập tồn đầu kỳ từ tệp

Hệ thống MUST cho tải tệp mẫu `.xlsx` và nhập tồn đầu kỳ cho các biến thể đã có vào một cửa hàng hoặc kho đang hoạt động. Trước khi ghi MUST hiện số dòng, tổng số lượng và tổng giá trị. Ghi xong, tồn và sổ kho MUST khớp nhau.

#### Scenario: Tệp đúng

- **WHEN** người có quyền tải tệp đúng, chọn nơi nhập, xem trước rồi bấm ghi
- **THEN** mọi dòng được ghi vào tồn và sổ kho với giá vốn trong tệp

#### Scenario: Chưa chọn nơi nhập

- **WHEN** tải tệp mà chưa chọn cửa hàng hoặc kho
- **THEN** chưa bấm ghi được và trang báo chọn nơi nhập

### Requirement: Một dòng sai thì không ghi gì

Hệ thống MUST báo số dòng và lý do, và MUST NOT ghi dòng nào khi tệp có: mã không tồn tại, số lượng không phải số nguyên dương, giá vốn thiếu hoặc âm, hai dòng cùng một biến thể, hoặc biến thể đã có tồn hay nhập xuất ở nơi nhập.

#### Scenario: Dòng sai

- **WHEN** tệp có một dòng sai
- **THEN** trang nêu số dòng đó và không ghi được

#### Scenario: Hàng đã có biến động

- **Trước đó** một biến thể đã có nhập xuất ở nơi nhập
- **WHEN** tệp có biến thể đó
- **THEN** báo dùng phiếu nhập hoặc kiểm kê, không ghi gì

#### Scenario: Nhập hai lần

- **Trước đó** tệp đã được ghi
- **WHEN** ghi lại cùng tệp cho cùng nơi
- **THEN** bị từ chối, tồn không đổi

### Requirement: Chỉ người duyệt được của đơn vị mới nhập

Hệ thống MUST chỉ cho chủ và người có quyền duyệt chứng từ ở chính đơn vị nhận hoặc cấp trên của nó nhập tồn đầu kỳ từ tệp. Người khác MUST NOT mở được trang hay ghi được.

#### Scenario: Thủ kho, thu ngân

- **WHEN** thủ kho hoặc thu ngân mở trang hoặc gọi ghi
- **THEN** bị từ chối

#### Scenario: Ngoài phạm vi

- **WHEN** quản lý nhập cho cửa hàng không thuộc phạm vi của mình
- **THEN** bị từ chối, không ghi gì
