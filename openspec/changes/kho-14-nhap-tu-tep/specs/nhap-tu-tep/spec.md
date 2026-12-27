## ADDED Requirements

### Requirement: Nhập sản phẩm và tồn đầu kỳ từ tệp
Hệ thống MUST cho người được tạo sản phẩm tải mẫu `.xlsx`, tải tệp lên, xem trước lỗi theo dòng và ghi toàn bộ sản phẩm, biến thể, tồn đầu kỳ trong một giao dịch. Còn một dòng lỗi thì MUST NOT ghi bất cứ dòng nào.

#### Scenario: Tệp hợp lệ
- **WHEN** người đủ quyền chọn nơi nhập và nhập tệp 100 sản phẩm hợp lệ
- **THEN** có đủ 100 sản phẩm bản nháp
- **Và** tồn từng biến thể bằng tổng sổ kho của nó

#### Scenario: Một dòng sai
- **WHEN** tệp có một dòng sai
- **THEN** trang chỉ đúng số dòng đó, nút "Nhập" tắt và không có sản phẩm nào được thêm

#### Scenario: Nhập lại cùng tệp
- **WHEN** tệp đã nhập được tải lên lần nữa
- **THEN** bị từ chối vì trùng mã hàng

### Requirement: Quyền nhập từ tệp
Hệ thống MUST kiểm quyền tạo sản phẩm ở máy chủ, và quyền nhập tồn đầu kỳ khi tệp có số lượng lớn hơn 0.

#### Scenario: Không có quyền tạo sản phẩm
- **WHEN** người không được tạo sản phẩm mở trang hoặc gọi ghi
- **THEN** bị chặn

#### Scenario: Có quyền tạo nhưng không được nhập tồn
- **WHEN** thủ kho ở cửa hàng nhập tệp có số lượng tồn
- **THEN** bị chặn và không ghi gì
- **Và** tệp không có số lượng thì nhập được
