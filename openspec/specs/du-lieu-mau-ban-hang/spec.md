# du-lieu-mau-ban-hang Specification

## Purpose

Cung cấp kịch bản vận hành có sản phẩm, ảnh, nhân sự, khách hàng, nhập và phân phối hàng, mua bán, bảo hành và trả hàng trên máy phát triển; dữ liệu có thể đối chiếu và chạy lại mà không làm mất dữ liệu hiện có.

## Requirements

### Requirement: Danh mục mẫu đa dạng

Bộ dữ liệu MUST bổ sung 200 sản phẩm khác nhau thuộc khoảng 20 loại hàng, thêm ít nhất 10 nhóm con phù hợp. Mỗi sản phẩm MUST có tên, đường dẫn riêng, mô tả, giá, biến thể và trạng thái cho phép xuất hiện trên trang cửa hàng. Mã hàng và mã vạch nếu có MUST không trùng.

#### Scenario: Bổ sung trên dữ liệu đang dùng để phát triển

- **Trước đó** có 57 sản phẩm không thuộc bộ dữ liệu mới
- **WHEN** người vận hành chạy bộ dữ liệu mẫu lần đầu thành công
- **THEN** có 257 sản phẩm, 200 sản phẩm mới có thông tin và ảnh, các sản phẩm cũ được giữ nguyên

### Requirement: Ảnh tượng trưng phù hợp loại hàng

Sản phẩm mới và sản phẩm hiện có đang thiếu ảnh MUST được gắn ảnh tượng trưng phù hợp loại hàng. Ảnh MUST đọc được từ kho ảnh của ứng dụng, có văn bản thay thế tiếng Việt, không phụ thuộc dịch vụ ảnh bên ngoài khi xem trang. Ảnh đã được người dùng gắn MUST NOT bị thay thế.

#### Scenario: Xem ảnh ở danh sách và chi tiết

- **WHEN** khách mở trang cửa hàng rồi mở một sản phẩm đã bổ sung ảnh
- **THEN** cả thẻ sản phẩm và trang chi tiết đều có ảnh phù hợp, không có liên kết ảnh hỏng

#### Scenario: Sản phẩm đã có ảnh riêng

- **WHEN** chạy lại bộ dữ liệu sau khi người dùng thay ảnh đại diện
- **THEN** ảnh riêng vẫn được giữ nguyên

### Requirement: Một trăm tài khoản khách đủ thông tin

Bộ dữ liệu MUST tạo 100 tài khoản tên hiển thị `User1`–`User100`, email `user1@example.test`–`user100@example.test`, mỗi tài khoản gắn một hồ sơ khách có họ tên, điện thoại không trùng, địa chỉ, ngày sinh và ghi chú mẫu. Tài khoản MUST hoạt động, email được đánh dấu đã xác nhận để thử mua hàng, và mật khẩu chung do người dùng chỉ định MUST được băm.

#### Scenario: Đăng nhập bằng tài khoản mẫu

- **WHEN** khách nhập email mẫu và mật khẩu chung đúng tại trang đăng nhập
- **THEN** đăng nhập thành công; trang tài khoản hiện đúng tên hiển thị, điện thoại và địa chỉ của người đó

#### Scenario: Giữ ý nghĩa các trường chưa phát sinh

- **WHEN** tạo tài khoản và hồ sơ khách mẫu
- **THEN** các trường nhân viên, xác thực hai bước, mã ghi nhớ và thời điểm ngừng nhận thư được để trống nếu không áp dụng; các mốc tạo và cập nhật được ghi hợp lệ

### Requirement: Giữ phạm vi quyền khách hàng

Tài khoản khách mẫu MUST không có phân công nhân viên, quyền quản trị hoặc quyền xem hồ sơ của khách khác. Phạm vi xem của quản lý MUST dựa trên đơn phát sinh trong kịch bản như dữ liệu bình thường; bộ dữ liệu MUST NOT bỏ kiểm tra phạm vi hoặc nâng quyền cho khách.

#### Scenario: Khách mở trang quản trị

- **WHEN** một tài khoản mẫu đã đăng nhập mở `/admin`
- **THEN** hệ thống từ chối truy cập theo cơ chế hiện có

#### Scenario: Quản lý xem khách chưa có đơn trong phạm vi

- **WHEN** quản lý mở danh sách khách hoặc đường dẫn một khách mẫu chưa có đơn trong đơn vị mình
- **THEN** khách đó không được hiển thị cho quản lý; chủ doanh nghiệp vẫn xem được

### Requirement: Nhập và phân phối hàng có chứng từ

Tồn mới của kịch bản MUST phát sinh qua phiếu nhập từ nhà cung cấp và phiếu chuyển tới cửa hàng. Mỗi cửa hàng MUST nhận danh mục đa dạng khác nhau, mọi sản phẩm mới có hàng tại ít nhất một cửa hàng. Phiếu nháp, chờ duyệt và đang chuyển MUST tuân thủ tác động kho của trạng thái đó.

#### Scenario: Đối chiếu tồn sau khi tạo

- **WHEN** tạo xong dữ liệu cho các biến thể mới
- **THEN** tồn theo từng cửa hàng và biến thể khớp sổ kho, nhập hàng, nhận chuyển, xuất bán và hàng trả; không có tồn âm

#### Scenario: Phiếu đang chuyển

- **WHEN** người vận hành xem phiếu đã xuất nhưng chưa nhận
- **THEN** kho gửi đã giảm, cửa hàng nhận chưa tăng; có người lập, duyệt và thời điểm xuất hợp lệ

### Requirement: Nhân sự theo cấp quản lý

Chủ MUST phân công quản lý khu vực hoặc chuỗi; quản lý MUST phân công 4–7 nhân viên mẫu cho mỗi cửa hàng thuộc phạm vi, đủ quản lý cửa hàng, thủ kho, thu ngân và kỹ thuật viên. Bộ dữ liệu MUST lưu đúng người thực hiện và MUST NOT gỡ hoặc sửa phân công cũ.

#### Scenario: Xem phân công khu vực

- **WHEN** quản lý khu vực mở danh sách nhân viên mẫu
- **THEN** chỉ thấy người trong phạm vi, có vai trò và cửa hàng đúng; nhật ký cho biết quản lý đã phân công

### Requirement: Đơn mua và báo cáo đa trạng thái

Kịch bản MUST tạo 300 đơn mua, gồm 250 trực tuyến và 50 tại quầy. Toàn bộ đơn mua MUST phân bổ thành 40 chờ xác nhận, 60 đang giao, 170 hoàn thành, 15 giao thất bại và 15 đã hủy. Khách, giỏ, cửa hàng, người thao tác và ngày giờ MUST đa dạng, hợp lệ; tổng báo cáo MUST được tính từ chứng từ.

#### Scenario: Quản lý xem hoạt động của cửa hàng

- **WHEN** quản lý xem tổng quan, đơn hàng và ca làm trong khoảng ngày của kịch bản
- **THEN** có doanh thu và các đơn đang xử lý đúng phạm vi; người giao thuộc cửa hàng, thanh toán gắn ca theo nghiệp vụ hiện hành

#### Scenario: Khách xem lịch sử

- **WHEN** một khách mẫu mở đơn đã mua
- **THEN** có các đơn của khách đó, không thấy dữ liệu của khách khác hoặc giá vốn

### Requirement: Trả hàng và bảo hành mẫu

Kịch bản MUST tạo 20 lượt trả từ đơn hoàn thành đủ điều kiện, gồm 10 lượt trả một phần và 10 lượt trả toàn bộ. MUST tạo 30 phiếu bảo hành: 8 tiếp nhận, 10 đang xử lý, 6 chờ trả, 6 đã trả. Ngoài các phiếu này MUST có dữ liệu đơn hàng còn và hết hạn bảo hành để tra cứu.

#### Scenario: Đối chiếu sau trả hàng

- **WHEN** xem đơn trả và đơn gốc
- **THEN** có dòng trả và tiền hoàn âm, số lượng không vượt đã mua, tồn tăng đúng; điểm, hóa đơn và doanh thu điều chỉnh theo nghiệp vụ

#### Scenario: Xem phiếu bảo hành

- **WHEN** người có quyền lọc theo từng trạng thái bảo hành
- **THEN** thấy phiếu mẫu có đơn gốc, máy, khách, cửa hàng tiếp nhận, người phụ trách và các mốc tương ứng; khách chỉ thấy phần thông tin công khai thuộc mình

### Requirement: Chạy lại và từ chối xung đột

Bộ dữ liệu MUST chỉ chạy ở môi trường phát triển hoặc kiểm thử, dùng định danh ổn định và lưu bước đã hoàn tất. Chạy lại MUST không tạo trùng hoặc ghi đè dữ liệu đã sửa. Xung đột định danh MUST được báo trước khi tạo bước phụ thuộc; lỗi giữa chừng MUST quay lui bước đang chạy và giữ dấu vết các bước thành công để tiếp tục.

#### Scenario: Chạy hai lần

- **WHEN** chạy thành công bộ dữ liệu hai lần liên tiếp
- **THEN** số sản phẩm, tài khoản, ảnh, phân công, phiếu kho, đơn hàng, thanh toán và phiếu bảo hành thuộc bộ dữ liệu không tăng ở lần thứ hai

#### Scenario: Email thuộc tài khoản có sẵn

- **WHEN** email dự kiến tạo đã thuộc một tài khoản khác
- **THEN** lượt chạy dừng với thông báo xung đột; không thay mật khẩu, quyền hoặc hồ sơ của tài khoản đó

#### Scenario: Chạy trên máy chủ thật

- **WHEN** chạy bộ dữ liệu ngoài môi trường phát triển và kiểm thử
- **THEN** bộ dữ liệu từ chối trước khi tạo bản ghi hoặc tệp ảnh

#### Scenario: Tiếp tục lượt chạy bị gián đoạn

- **WHEN** chạy lại sau khi một bước nghiệp vụ gặp lỗi
- **THEN** các bước đã thành công không được thực hiện lần nữa; bước còn thiếu tiếp tục với cùng lựa chọn ngẫu nhiên và mốc thời gian đã lưu

### Requirement: Dữ liệu giả lập không gửi ra bên ngoài

Kịch bản MUST giữ các sự kiện nghiệp vụ tính tồn, điểm, doanh thu và hóa đơn nội bộ. Thư và hóa đơn MUST dùng cơ chế giả lập trong lượt chạy, MUST NOT gửi thư thật, tạo giao dịch ngân hàng thật hoặc để việc gửi thật nằm chờ trong hàng đợi.

#### Scenario: Hoàn thành đơn mẫu

- **WHEN** hoàn thành hoặc trả một đơn mẫu
- **THEN** số liệu liên quan được cập nhật, hóa đơn giả lập được ghi nhận và không có yêu cầu gửi ra dịch vụ thật
