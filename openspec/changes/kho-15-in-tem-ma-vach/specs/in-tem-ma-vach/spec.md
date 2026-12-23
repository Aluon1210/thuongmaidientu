## ADDED Requirements

### Requirement: In tem cho biến thể

Người có quyền xem sản phẩm MUST chọn được số tem cho từng biến thể, xem trước và in tem khổ 50×30 mm gồm tên, thuộc tính, giá và mã vạch Code 128.

#### Scenario: Số tem mặc định

- **WHEN** mở trang in tem của một sản phẩm
- **THEN** mỗi biến thể đang bán có một tem, biến thể đã ngừng bán có không tem

#### Scenario: Không có quyền

- **WHEN** người không có quyền xem sản phẩm mở thẳng đường dẫn in tem
- **THEN** hệ thống từ chối

### Requirement: Mã trên tem quét ra đúng một biến thể

Tem MUST mang mã vạch của biến thể, nếu chưa có thì mang mã hàng. Hệ thống MUST NOT in tem khi mã không quét được hoặc trỏ tới hai biến thể, và MUST nêu lý do.

#### Scenario: Chưa có mã vạch

- **WHEN** biến thể chỉ có mã hàng
- **THEN** tem mang mã hàng

#### Scenario: Mã không in được

- **WHEN** mã có chữ có dấu, hoặc quá dài so với khổ tem, hoặc trùng mã vạch của biến thể khác
- **THEN** biến thể đó không có tem và màn hình nêu lý do
