# hang-cua-cua-hang Specification

## Purpose

Quy định việc cửa hàng chọn mặt hàng mình bán từ danh mục chung của doanh nghiệp, trước khi hàng thật về qua phiếu nhập.

## Requirements

### Requirement: Chọn sản phẩm từ danh mục chung

Người có quyền chọn hàng MUST đưa được biến thể đang bán từ danh mục chung vào cửa hàng trong phạm vi của mình; mỗi biến thể được một dòng tồn số lượng 0, dòng đã có MUST giữ nguyên. Việc chọn MUST NOT tạo hay sửa sản phẩm.

#### Scenario: Chọn lần đầu

- **WHEN** quản lý A01 chọn hai biến thể vào A01
- **THEN** A01 có hai dòng tồn số lượng 0, sổ kho không đổi

#### Scenario: Chọn lại biến thể đang có hàng

- **Trước đó** A01 còn 5 cái của một biến thể
- **WHEN** quản lý chọn lại biến thể đó
- **THEN** vẫn một dòng tồn, số lượng 5 và giá vốn giữ nguyên

#### Scenario: Ngoài phạm vi hoặc không có quyền

- **WHEN** quản lý A01 chọn hàng cho B01, hoặc thủ kho chọn hàng cho A01
- **THEN** bị từ chối, không dòng nào được tạo

#### Scenario: Đơn vị hoặc biến thể không hợp lệ

- **WHEN** chọn cho một kho, hoặc chọn biến thể đã ngừng bán
- **THEN** bị từ chối, không dòng nào được tạo

### Requirement: Trang chọn hàng cho cửa hàng

Trang quản trị MUST cho người có quyền chọn hàng xem danh mục chung, biết mặt hàng nào cửa hàng đã có, và đưa nhiều mặt hàng vào một cửa hàng trong phạm vi sau khi xác nhận. Trang MUST NOT cho tạo hay sửa sản phẩm.

#### Scenario: Chọn và đưa vào

- **WHEN** quản lý A01 đánh dấu hai mặt hàng chưa có rồi xác nhận
- **THEN** A01 có hai dòng tồn số lượng 0, bảng ghi "Đã chọn" và không đánh dấu lại được

#### Scenario: Không có quyền

- **WHEN** thủ kho mở thẳng đường dẫn trang
- **THEN** bị từ chối

#### Scenario: Cửa hàng ngoài phạm vi

- **WHEN** quản lý A01 gửi yêu cầu cho B01
- **THEN** bị từ chối, không dòng nào được tạo

#### Scenario: Không có cửa hàng

- **WHEN** chưa chọn cửa hàng
- **THEN** bảng trống và nhắc chọn cửa hàng

### Requirement: Mức tồn tối thiểu theo cửa hàng
Người có quyền chọn hàng MUST đặt được mức tồn tối thiểu (số nguyên từ 0) cho nhiều mặt hàng của một cửa hàng trong phạm vi trong một lần. Việc đặt MUST NOT đổi số lượng tồn hay giá vốn. Một dòng sai thì MUST NOT dòng nào được đổi.

#### Scenario: Đặt nhiều dòng
- **WHEN** quản lý A01 đặt mức cho hai mặt hàng A01 đã chọn
- **THEN** hai dòng có mức mới, số lượng và giá vốn giữ nguyên

#### Scenario: Mặt hàng chưa chọn hoặc số sai
- **WHEN** gửi kèm một mặt hàng A01 chưa chọn, hoặc một mức âm
- **THEN** bị từ chối, không dòng nào đổi

#### Scenario: Không có quyền hoặc ngoài phạm vi
- **WHEN** thủ kho đặt mức, hoặc quản lý A01 đặt cho B01
- **THEN** bị từ chối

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
