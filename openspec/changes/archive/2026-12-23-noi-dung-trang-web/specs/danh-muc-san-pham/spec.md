## ADDED Requirements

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
