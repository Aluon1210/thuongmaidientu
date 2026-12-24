## ADDED Requirements

### Requirement: Trang thêm sản phẩm hai cột

Trang thêm và trang sửa sản phẩm MUST có hộp Đăng với nút lưu riêng cho bản nháp và cho đăng. Lưu không thành công MUST NOT đổi trạng thái đang chọn. Khi tên trùng, đường dẫn tự tạo MUST thêm số để không trùng.

#### Scenario: Đăng ngay

- **WHEN** chủ điền đủ thông tin và bấm "Đăng"
- **THEN** sản phẩm được lưu ở trạng thái đã đăng và mở được trên trang khách

#### Scenario: Thiếu giá khi đăng

- **WHEN** chủ bấm "Đăng" mà chưa nhập mã hàng, giá bán
- **THEN** biểu mẫu báo lỗi tại ô thiếu, không lưu gì và trạng thái vẫn là bản nháp

### Requirement: Tạo biến thể từ thuộc tính

Biểu mẫu MUST tạo được mọi tổ hợp còn thiếu từ giá trị của một hoặc hai thuộc tính, kèm mã hàng gợi ý không trùng, và MUST NOT đổi biến thể đã lưu.

#### Scenario: Hai thuộc tính

- **WHEN** chủ nhập Màu gồm Đỏ, Đen và Cỡ gồm M, L rồi bấm "Tạo biến thể"
- **THEN** biểu mẫu có 4 biến thể; bấm lần nữa không thêm dòng nào

### Requirement: Mô tả có định dạng

Mô tả sản phẩm MUST soạn được chữ đậm, tiêu đề, danh sách, liên kết và ảnh từ kho. Ảnh đang chèn trong mô tả MUST NOT xóa được.

#### Scenario: Mô tả nhập trước đây

- **Trước đó** sản phẩm có mô tả chữ thường nhiều dòng
- **WHEN** chủ mở sản phẩm và lưu
- **THEN** mô tả giữ nguyên chữ và cách xuống dòng
