# Kho

## Purpose

Lưu tồn kho của từng cửa hàng và kho, giá vốn bình quân, sổ kho, nhà cung cấp và công nợ, cùng các phiếu nhập hàng, chuyển kho và kiểm kê kèm thông tin duyệt.

## Requirements

### Requirement: Một dòng tồn cho mỗi đơn vị và biến thể

Hệ thống MUST lưu tồn kho theo cặp đơn vị và biến thể, kèm số lượng, giá vốn bình quân và mức tồn tối thiểu. Cơ sở dữ liệu MUST từ chối dòng tồn thứ hai cho cùng một cặp. Có dòng tồn nghĩa là đơn vị đó có bán hoặc chứa biến thể đó.

#### Scenario: Trùng dòng tồn

- **Trước đó** cửa hàng A01 đã có dòng tồn cho biến thể "AT-DO-M"
- **WHEN** lưu thêm một dòng tồn cho A01 và "AT-DO-M"
- **THEN** cơ sở dữ liệu từ chối bản ghi thứ hai

#### Scenario: Cửa hàng chọn sản phẩm để bán

- **WHEN** quản lý A01 chọn sản phẩm có ba biến thể vào cửa hàng
- **THEN** A01 có ba dòng tồn với số lượng 0

### Requirement: Giá vốn bình quân riêng cho từng đơn vị

Giá vốn bình quân MUST lưu trên dòng tồn, tính bằng đồng, nên cùng một biến thể có thể có giá vốn khác nhau ở các đơn vị khác nhau.

#### Scenario: Hai cửa hàng nhập giá khác nhau

- **WHEN** A01 nhập biến thể với giá 100.000đ và B01 nhập cùng biến thể với giá 120.000đ
- **THEN** dòng tồn của A01 lưu giá vốn 100.000đ, dòng tồn của B01 lưu 120.000đ

### Requirement: Sổ kho ghi mọi lần tồn thay đổi

Mỗi lần số lượng tồn thay đổi, hệ thống MUST lưu một dòng sổ kho gồm đơn vị, biến thể, số lượng tăng hoặc giảm, giá vốn tại thời điểm đó, tồn sau thay đổi, chứng từ nguồn và người thực hiện.

#### Scenario: Truy lại nguồn gốc tồn kho

- **Trước đó** A01 đã nhập 10 cái qua một phiếu nhập và bán 2 cái qua một đơn
- **WHEN** xem sổ kho của biến thể đó tại A01
- **THEN** có hai dòng: +10 trỏ tới phiếu nhập, -2 trỏ tới đơn bán, tồn sau lần lượt là 10 và 8

### Requirement: Công nợ nhà cung cấp tính từ chứng từ

Nhà cung cấp MUST dùng chung toàn doanh nghiệp. Công nợ của một nhà cung cấp MUST bằng tổng tiền các phiếu nhập đã hoàn thành trừ tổng các lần trả tiền; hệ thống MUST NOT lưu số dư công nợ ở chỗ khác.

#### Scenario: Còn nợ sau khi trả một phần

- **Trước đó** nhà cung cấp có hai phiếu nhập hoàn thành 30 triệu và 20 triệu, và một lần trả 35 triệu
- **WHEN** xem công nợ của nhà cung cấp đó
- **THEN** công nợ là 15 triệu

#### Scenario: Phiếu nháp không tính nợ

- **Trước đó** nhà cung cấp có một phiếu nhập còn ở trạng thái nháp
- **WHEN** xem công nợ
- **THEN** phiếu nháp không được tính

### Requirement: Phiếu nhập hàng có trạng thái và người duyệt

Phiếu nhập MUST thuộc một đơn vị nhận hàng và một nhà cung cấp, có các dòng biến thể, số lượng và giá nhập. Trạng thái MUST là một trong: nháp, chờ duyệt, hoàn thành, đã hủy. Phiếu MUST lưu người tạo, người duyệt và thời điểm duyệt.

#### Scenario: Phiếu vượt hạn mức được duyệt

- **Trước đó** phiếu nhập 25 triệu vượt hạn mức 20 triệu trong Cài đặt
- **WHEN** quản lý cấp trên duyệt phiếu
- **THEN** phiếu lưu người duyệt và thời điểm duyệt

### Requirement: Phiếu chuyển kho có trạng thái và người duyệt

Phiếu chuyển kho MUST có đơn vị gửi và đơn vị nhận, các dòng biến thể, số lượng và giá vốn lúc xuất. Trạng thái MUST là một trong: nháp, chờ duyệt, đang chuyển, đã nhận, đã hủy. Phiếu MUST lưu người tạo, người duyệt, thời điểm duyệt, thời điểm xuất và thời điểm nhận.

#### Scenario: Chuyển từ kho chuỗi về cửa hàng

- **WHEN** kho chuỗi A lập phiếu chuyển 20 cái về A01, quản lý duyệt, kho xuất hàng rồi A01 nhận
- **THEN** phiếu lưu người duyệt, thời điểm xuất, thời điểm nhận và giá vốn lúc xuất của từng dòng

### Requirement: Phiếu kiểm kê lưu số hệ thống và số đếm thực tế

Phiếu kiểm kê MUST thuộc một đơn vị, mỗi dòng lưu biến thể, số lượng trên hệ thống lúc đếm và số lượng đếm được. Trạng thái MUST là một trong: nháp, chờ duyệt, hoàn thành, đã hủy. Phiếu MUST lưu người duyệt và thời điểm duyệt.

#### Scenario: Chênh lệch khi kiểm kê

- **WHEN** hệ thống ghi 12 cái nhưng nhân viên đếm được 10 cái
- **THEN** dòng kiểm kê lưu cả 12 và 10, chênh lệch -2 chờ quản lý duyệt

### Requirement: Không xóa dữ liệu đã có chứng từ

Cơ sở dữ liệu MUST chặn xóa nhà cung cấp đã có phiếu nhập hoặc phiếu trả tiền, và chặn xóa đơn vị đã có dòng tồn, dòng sổ kho hoặc phiếu kho.

#### Scenario: Xóa nhà cung cấp có phiếu nhập

- **Trước đó** nhà cung cấp đã có một phiếu nhập
- **WHEN** xóa nhà cung cấp đó
- **THEN** cơ sở dữ liệu từ chối việc xóa

#### Scenario: Xóa cửa hàng có tồn kho

- **Trước đó** cửa hàng A02 có dòng tồn kho
- **WHEN** xóa A02
- **THEN** cơ sở dữ liệu từ chối việc xóa

### Requirement: Một chỗ ghi kho dùng chung

Mọi thay đổi số lượng tồn từ chứng từ MUST đi qua `GhiKho`, trong cùng giao dịch cơ sở dữ liệu với chứng từ. Số lượng tồn MUST NOT xuống dưới 0. Một lần ghi có dòng bị từ chối thì MUST NOT ghi dòng nào.

#### Scenario: Nhập thêm làm đổi giá vốn bình quân

- **Trước đó** đơn vị có 5 cái, giá vốn bình quân 1.000đ
- **WHEN** nhập thêm 5 cái giá 2.000đ
- **THEN** tồn là 10, giá vốn bình quân 1.500đ và sổ kho có thêm một dòng +5

#### Scenario: Xuất quá số còn

- **Trước đó** đơn vị có 5 cái món A và 5 cái món B
- **WHEN** một chứng từ xuất 1 cái món A và 6 cái món B
- **THEN** hệ thống từ chối, tồn và sổ kho của cả hai món không đổi

#### Scenario: Ghi cho một đơn vị

- **WHEN** xuất hàng của cửa hàng A02
- **THEN** tồn của cửa hàng B01 không đổi

### Requirement: Ghi cùng lúc không làm sai tồn

Khi nhiều người ghi cùng một dòng tồn một lúc, hệ thống MUST cho kết quả như khi họ làm lần lượt.

#### Scenario: Nhiều đơn cùng lấy một món

- **Trước đó** cửa hàng còn 5 cái và có bốn đơn, mỗi đơn 2 cái
- **WHEN** bốn đơn được xác nhận cùng lúc
- **THEN** hai đơn thành công, hai đơn bị báo không đủ hàng, tồn còn 1

#### Scenario: Hai người cùng nhập tồn đầu kỳ

- **WHEN** hai người cùng nhập tồn đầu kỳ cho một biến thể ở một đơn vị
- **THEN** chỉ một lần được ghi, người còn lại nhận câu báo đã nhập
