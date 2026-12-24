## ADDED Requirements

### Requirement: Trang đặt mức tồn tối thiểu

Trang quản trị MUST cho người có quyền chọn hàng sửa mức tồn tối thiểu của nhiều mặt hàng ở một cửa hàng trong phạm vi và lưu một lần, chỉ gửi các dòng đã sửa. Khi một dòng nhập sai, trang MUST NOT ghi dòng nào.

#### Scenario: Sửa nhiều dòng

- **WHEN** quản lý A01 sửa mức hai mặt hàng rồi bấm "Lưu"
- **THEN** hai mức được ghi, dòng không sửa giữ nguyên
- **Và** ô "Hết và sắp hết hàng" hiện mặt hàng còn không quá mức vừa đặt

#### Scenario: Nhập sai

- **WHEN** một dòng là số âm hoặc ô trống
- **THEN** không mức nào đổi, trang nêu tên mặt hàng sai và giữ nguyên phần đã gõ

#### Scenario: Không có quyền hoặc ngoài phạm vi

- **WHEN** thủ kho mở thẳng đường dẫn, hoặc quản lý A01 gửi yêu cầu cho B01
- **THEN** bị từ chối, không mức nào đổi
