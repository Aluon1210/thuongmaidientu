# Quản trị sản phẩm

## Purpose

Quy định việc chủ doanh nghiệp quản lý nhóm hàng, sản phẩm, biến thể, ảnh và tồn đầu kỳ trong trang quản trị.

## Requirements

### Requirement: Chỉ đơn vị gốc quản lý danh mục

Hệ thống MUST chỉ cho tạo, sửa, xóa nhóm hàng, sản phẩm, ảnh, album và nhập tồn đầu kỳ khi người dùng đang làm ở đơn vị gốc và có quyền tương ứng.

#### Scenario: Cửa hàng không tự tạo sản phẩm

- **WHEN** người đang làm ở một cửa hàng mở đường dẫn tạo sản phẩm, dù vai trò có quyền tạo
- **THEN** hệ thống từ chối

#### Scenario: Cấp quyền nhập tồn đầu kỳ

- **WHEN** chủ mở một vai trò ở trang Vai trò
- **THEN** thấy và cấp được quyền nhập tồn đầu kỳ cho vai trò đó

### Requirement: Nhóm hàng hai cấp

Trang quản trị MUST chỉ cho chọn nhóm cha là nhóm cấp 1, và MUST yêu cầu nhập tên và một đường dẫn không trùng.

#### Scenario: Xóa nhóm còn sản phẩm

- **WHEN** chủ xóa nhóm còn sản phẩm hoặc còn nhóm con
- **THEN** hệ thống không xóa và báo lý do

### Requirement: Sản phẩm luôn có biến thể hợp lệ

Lưu sản phẩm MUST có ít nhất một biến thể, mỗi biến thể có mã hàng không trùng, giá bán không âm và giá trị cho mọi thuộc tính đã đặt tên. Hai biến thể của một sản phẩm MUST NOT trùng tổ hợp thuộc tính.

#### Scenario: Trùng mã hàng

- **WHEN** chủ lưu biến thể có mã hàng đã tồn tại
- **THEN** biểu mẫu báo lỗi tại ô mã hàng và không lưu gì

#### Scenario: Ngừng bán biến thể

- **Trước đó** biến thể đã được lưu
- **WHEN** chủ muốn bỏ biến thể đó
- **THEN** chỉ tắt được cờ đang bán, không xóa được

### Requirement: Đăng sản phẩm lên trang web

Sản phẩm mới MUST mặc định là bản nháp. Khi chọn đã đăng mà để trống thời điểm, hệ thống MUST ghi thời điểm hiện tại.

#### Scenario: Hẹn giờ

- **WHEN** chủ chọn đã đăng với thời điểm ở tương lai
- **THEN** trang cửa hàng chưa hiện sản phẩm cho đến thời điểm đó

### Requirement: Kho ảnh dùng chung

Chủ MUST tải được nhiều ảnh vào kho, xếp album, đặt chữ mô tả, và chọn ảnh có sẵn hoặc tải mới ngay trong biểu mẫu sản phẩm. Hệ thống MUST từ chối tệp không phải JPG, PNG, WebP; tệp lớn hơn 5 MB hoặc lớn hơn mức PHP của máy chủ cho phép; và ảnh có cạnh dài hơn 4096 điểm ảnh. Khung tải ảnh MUST ghi đúng các giới hạn đang áp dụng.

#### Scenario: Xóa ảnh đang dùng

- **WHEN** chủ xóa ảnh đang là ảnh đại diện của sản phẩm hoặc bài viết, ảnh biến thể hoặc nằm trong bộ ảnh
- **THEN** hệ thống không xóa và báo lý do

#### Scenario: Ảnh quá lớn

- **WHEN** chủ tải ảnh có cạnh dài hơn 4096 điểm ảnh
- **THEN** biểu mẫu báo lỗi kèm giới hạn và không lưu ảnh

#### Scenario: Ảnh đại diện trên trang web

- **WHEN** sản phẩm đã đăng có ảnh đại diện
- **THEN** trang cửa hàng hiện ảnh đó kèm chữ mô tả, hoặc tên sản phẩm nếu chưa có chữ mô tả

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

### Requirement: Soạn mô tả sản phẩm như bài viết

Trang thêm và sửa sản phẩm MUST cung cấp một phần mô tả chi tiết với định dạng chữ, màu, tô nền, căn lề, tiêu đề, danh sách, bảng, ảnh từ kho có mô tả và thay kích thước, sắp xếp khối, hoàn tác và làm lại như trình soạn bài viết.

#### Scenario: Soạn rồi mở lại

- **WHEN** người có quyền tại đơn vị gốc nhập mô tả, đổi thứ tự đoạn và ảnh, định dạng rồi lưu sản phẩm
- **THEN** mở lại sản phẩm giữ được nội dung, thứ tự và định dạng; nội dung thuộc chính sản phẩm

#### Scenario: Thao tác bằng bàn phím và trên điện thoại

- **WHEN** người soạn dùng bàn phím hoặc màn hình hẹp
- **THEN** có thể chuyển khối bằng nút lên xuống, định dạng và lưu qua cùng biểu mẫu

#### Scenario: Nội dung cũ và nội dung quá dài

- **WHEN** người soạn mở mô tả văn bản cũ
- **THEN** chữ và xuống dòng được giữ; nội dung vượt giới hạn hiện có báo lỗi tại mô tả và không lưu

#### Scenario: Không đủ quyền

- **WHEN** người không có quyền sửa hoặc đang ngoài đơn vị gốc truy cập trang sửa sản phẩm
- **THEN** hệ thống từ chối sửa mô tả như các thông tin sản phẩm khác
