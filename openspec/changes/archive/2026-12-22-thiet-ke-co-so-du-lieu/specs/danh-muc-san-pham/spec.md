# Đặc tả thay đổi

## Purpose

Lưu danh mục sản phẩm dùng chung cho mọi chuỗi và cửa hàng: nhóm hàng, sản phẩm, biến thể, mã hàng, mã vạch và một giá bán chung do văn phòng quản lý.

## ADDED Requirements

### Requirement: Biến thể là đơn vị bán và lưu kho

Hệ thống MUST lưu mỗi thứ bán được là một biến thể thuộc một sản phẩm. Biến thể có tối đa hai giá trị thuộc tính, tên thuộc tính đặt ở sản phẩm. Tồn kho, dòng phiếu và dòng đơn MUST tham chiếu biến thể, không tham chiếu sản phẩm.

#### Scenario: Sản phẩm có màu và kích cỡ

- **WHEN** văn phòng lưu sản phẩm "Áo thun" với thuộc tính "Màu" và "Kích cỡ", và biến thể "Đỏ / M"
- **THEN** sản phẩm lưu tên hai thuộc tính, biến thể lưu giá trị "Đỏ" và "M"

#### Scenario: Sản phẩm không có biến thể

- **WHEN** văn phòng lưu sản phẩm không có thuộc tính nào
- **THEN** hệ thống lưu một biến thể duy nhất với giá trị thuộc tính để trống

### Requirement: Mã hàng không trùng

Mỗi biến thể MUST có một mã hàng, và cơ sở dữ liệu MUST từ chối hai biến thể cùng mã hàng.

#### Scenario: Trùng mã hàng

- **Trước đó** đã có biến thể mã hàng "AT-DO-M"
- **WHEN** lưu thêm một biến thể mã hàng "AT-DO-M"
- **THEN** cơ sở dữ liệu từ chối bản ghi thứ hai

### Requirement: Mã vạch không trùng nếu có

Mã vạch của biến thể là tùy chọn. Cơ sở dữ liệu MUST từ chối hai biến thể cùng một mã vạch, và MUST cho phép nhiều biến thể chưa có mã vạch.

#### Scenario: Trùng mã vạch

- **Trước đó** đã có biến thể mã vạch "8930000000017"
- **WHEN** lưu thêm một biến thể cùng mã vạch đó
- **THEN** cơ sở dữ liệu từ chối bản ghi thứ hai

#### Scenario: Nhiều biến thể chưa có mã vạch

- **WHEN** lưu hai biến thể đều không có mã vạch
- **THEN** cả hai được lưu

### Requirement: Một giá bán chung

Giá bán MUST lưu trên biến thể, tính bằng đồng, không có phần lẻ. Hệ thống MUST NOT lưu giá riêng theo chuỗi hay cửa hàng.

#### Scenario: Cùng giá ở hai cửa hàng

- **Trước đó** biến thể có giá 150.000đ
- **WHEN** cửa hàng A01 và cửa hàng B01 đọc giá biến thể đó
- **THEN** cả hai nhận 150.000đ

### Requirement: Thời hạn bảo hành theo sản phẩm

Mỗi sản phẩm MUST có thời hạn bảo hành tính bằng tháng, áp dụng cho mọi biến thể của sản phẩm. Giá trị 0 nghĩa là không bảo hành và là giá trị mặc định.

#### Scenario: Sản phẩm bảo hành 12 tháng

- **WHEN** văn phòng đặt thời hạn bảo hành 12 tháng cho sản phẩm "Tai nghe X"
- **THEN** mọi biến thể của "Tai nghe X" có thời hạn bảo hành 12 tháng

#### Scenario: Sản phẩm không bảo hành

- **WHEN** văn phòng tạo sản phẩm mà không nhập thời hạn bảo hành
- **THEN** sản phẩm có thời hạn bảo hành 0, tức không bảo hành

### Requirement: Thuế suất GTGT theo sản phẩm

Mỗi sản phẩm MUST lưu mã thuế suất GTGT dùng khi xuất hóa đơn điện tử: `0`, `5`, `8`, `10`, `KCT` (không chịu thuế) hoặc `KKKNT` (không kê khai, tính nộp thuế). Mặc định là `10`. Giá bán MUST hiểu là đã gồm thuế.

#### Scenario: Mặt hàng được giảm thuế

- **WHEN** kế toán đặt thuế suất `8` cho sản phẩm "Áo thun"
- **THEN** sản phẩm lưu mã thuế suất `8`, giá bán của các biến thể vẫn là giá đã gồm thuế

### Requirement: Ngừng bán thì tắt, không xóa

Sản phẩm và biến thể MUST có cờ đang bán. Cơ sở dữ liệu MUST chặn xóa biến thể đã có dòng tồn kho, dòng phiếu hoặc dòng đơn, để giữ lịch sử.

#### Scenario: Xóa biến thể đã bán

- **Trước đó** biến thể đã xuất hiện trong một dòng đơn
- **WHEN** xóa biến thể đó
- **THEN** cơ sở dữ liệu từ chối việc xóa

#### Scenario: Tắt biến thể

- **WHEN** văn phòng tắt cờ đang bán của biến thể
- **THEN** biến thể vẫn còn, các đơn cũ vẫn đọc được biến thể đó

### Requirement: Nhóm hàng phân cấp

Sản phẩm MUST thuộc tối đa một nhóm hàng. Nhóm hàng có thể có nhóm cha. Cơ sở dữ liệu MUST chặn xóa nhóm hàng còn sản phẩm hoặc còn nhóm con.

#### Scenario: Xóa nhóm còn sản phẩm

- **Trước đó** nhóm "Áo" có sản phẩm
- **WHEN** xóa nhóm "Áo"
- **THEN** cơ sở dữ liệu từ chối việc xóa

### Requirement: Đường dẫn sản phẩm trên trang web không trùng

Mỗi sản phẩm MUST có một đường dẫn không trùng với sản phẩm khác, dùng cho trang sản phẩm trên trang web.

#### Scenario: Trùng đường dẫn

- **Trước đó** đã có sản phẩm đường dẫn "ao-thun"
- **WHEN** lưu thêm sản phẩm cùng đường dẫn "ao-thun"
- **THEN** cơ sở dữ liệu từ chối bản ghi thứ hai
