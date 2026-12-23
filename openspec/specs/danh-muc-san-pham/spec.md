# Danh mục sản phẩm

## Purpose

Lưu danh mục sản phẩm dùng chung cho mọi chuỗi và cửa hàng: nhóm hàng, sản phẩm, biến thể, mã hàng, mã vạch và một giá bán chung do văn phòng quản lý.

## Requirements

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

### Requirement: Trạng thái đăng sản phẩm lên trang web

Sản phẩm MUST có trạng thái đăng `ban_nhap`, `cho_duyet` hoặc `da_dang`, mặc định `ban_nhap`, và thời điểm đăng. Trạng thái đăng chỉ quyết định việc hiện trên trang web; cờ đang bán vẫn quyết định việc còn kinh doanh ở quầy và trên trang web. Sản phẩm MUST chỉ hiện trên trang web khi đang bán, trạng thái là `da_dang` và thời điểm đăng không muộn hơn hiện tại.

#### Scenario: Sản phẩm mới bán ở quầy nhưng chưa lên trang web

- **WHEN** văn phòng tạo sản phẩm mà không chọn trạng thái đăng
- **THEN** sản phẩm có trạng thái `ban_nhap`, bán được ở quầy và không hiện trên trang web

#### Scenario: Hẹn giờ mở bán trực tuyến

- **Trước đó** sản phẩm đang bán, trạng thái `da_dang`, thời điểm đăng 20:00 ngày 31/12/2026
- **WHEN** khách mở trang sản phẩm lúc 19:00 ngày 31/12/2026
- **THEN** sản phẩm chưa hiện
- **Và** từ 20:00 ngày đó sản phẩm hiện mà không cần ai thao tác thêm

#### Scenario: Ngừng bán sản phẩm đã đăng

- **Trước đó** sản phẩm đã đăng và đang hiện trên trang web
- **WHEN** văn phòng tắt cờ đang bán
- **THEN** sản phẩm không còn hiện trên trang web, trạng thái đăng giữ nguyên

### Requirement: Đường dẫn nhóm hàng trên trang web không trùng

Nhóm hàng MUST lưu được đường dẫn dùng cho trang danh mục trên trang web. Cơ sở dữ liệu MUST từ chối hai nhóm hàng cùng đường dẫn và MUST cho phép nhiều nhóm hàng chưa có đường dẫn.

#### Scenario: Trùng đường dẫn nhóm hàng

- **Trước đó** đã có nhóm hàng đường dẫn "tai-nghe"
- **WHEN** lưu thêm nhóm hàng cùng đường dẫn "tai-nghe"
- **THEN** cơ sở dữ liệu từ chối bản ghi thứ hai

#### Scenario: Nhóm hàng chưa có đường dẫn

- **WHEN** lưu hai nhóm hàng đều chưa có đường dẫn
- **THEN** cả hai được lưu

### Requirement: Đánh giá sản phẩm có duyệt

Đánh giá MUST thuộc một sản phẩm, có số sao từ 1 đến 5, nhận xét có thể để trống, và mặc định ở trạng thái `cho_duyet`. Chỉ đánh giá `da_duyet` MUST hiện trên trang web và được tính vào điểm trung bình; `thu_rac` đánh dấu thư rác. Cửa hàng MUST trả lời được mỗi đánh giá một lần, có ghi thời điểm trả lời. Xóa sản phẩm MUST xóa luôn đánh giá của sản phẩm đó.

#### Scenario: Đánh giá mới chờ duyệt

- **WHEN** khách gửi đánh giá 5 sao cho "Tai nghe X"
- **THEN** đánh giá có trạng thái `cho_duyet`, chưa hiện và chưa tính vào điểm trung bình

#### Scenario: Điểm trung bình chỉ tính đánh giá đã duyệt

- **Trước đó** "Tai nghe X" có hai đánh giá đã duyệt 4 sao và 5 sao, một đánh giá chờ duyệt 1 sao
- **WHEN** trang sản phẩm tính điểm trung bình
- **THEN** điểm trung bình là 4,5 trên 2 đánh giá

### Requirement: Người gửi đánh giá

Đánh giá MUST lưu họ tên người gửi; khách có tài khoản thì gắn tài khoản, khách vãng lai thì lưu thêm email. Email MUST NOT hiện trên trang web. Xóa tài khoản MUST giữ lại đánh giá.

#### Scenario: Khách vãng lai đánh giá

- **WHEN** khách không đăng nhập gửi đánh giá kèm họ tên và email
- **THEN** đánh giá được lưu với họ tên và email, trang web chỉ hiện họ tên sau khi duyệt

#### Scenario: Khách xóa tài khoản

- **Trước đó** khách có tài khoản đã có đánh giá được duyệt
- **WHEN** khách xóa tài khoản trang web
- **THEN** đánh giá vẫn còn, không còn gắn tài khoản

### Requirement: Ảnh sản phẩm và biến thể chọn từ kho ảnh

Sản phẩm MUST có tối đa một ảnh đại diện và một bộ ảnh có thứ tự; mỗi biến thể MUST có tối đa một ảnh riêng. Mọi ảnh này MUST là ảnh trong kho ảnh chung. Một ảnh MUST NOT nằm hai lần trong bộ ảnh của cùng một sản phẩm. Xóa sản phẩm MUST gỡ bộ ảnh của sản phẩm đó nhưng giữ ảnh trong kho.

#### Scenario: Biến thể có ảnh riêng

- **Trước đó** sản phẩm "Áo thun" có biến thể "Đỏ / M" gắn ảnh "ao-do.jpg"
- **WHEN** khách chọn biến thể "Đỏ / M" trên trang sản phẩm
- **THEN** trang hiện ảnh "ao-do.jpg"

#### Scenario: Sắp xếp bộ ảnh

- **WHEN** văn phòng kéo ảnh thứ ba lên đầu bộ ảnh của sản phẩm
- **THEN** bộ ảnh lưu thứ tự mới và trang sản phẩm hiện ảnh đó trước

#### Scenario: Gắn trùng ảnh vào bộ ảnh

- **Trước đó** ảnh "ao-do.jpg" đã nằm trong bộ ảnh của "Áo thun"
- **WHEN** gắn "ao-do.jpg" vào bộ ảnh của "Áo thun" thêm lần nữa
- **THEN** cơ sở dữ liệu từ chối liên kết thứ hai

#### Scenario: Xóa sản phẩm có bộ ảnh

- **Trước đó** sản phẩm chưa có tồn kho, phiếu hay đơn, có bộ ảnh hai ảnh
- **WHEN** xóa sản phẩm
- **THEN** bộ ảnh của sản phẩm không còn, hai ảnh vẫn còn trong kho
