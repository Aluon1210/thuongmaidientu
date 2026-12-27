# Ngôn ngữ hiển thị

## Purpose

Cho phép khách hàng và nhân viên chọn ngôn ngữ để đọc giao diện cùng nội dung trên trang web và trang quản trị, mặc định tiếng Việt, dùng bảng dịch soạn sẵn cho chữ giao diện và dịch tự động không có phí dịch vụ theo lượt cho nội dung dài.

## ADDED Requirements

### Requirement: Tiếng Việt mặc định và ghi nhớ lựa chọn

Hệ thống MUST mặc định hiển thị tiếng Việt khi chưa có lựa chọn hợp lệ. Lựa chọn MUST được dùng chung giữa trang web và trang quản trị trên cùng trình duyệt, được nhớ khi tải lại nếu trình duyệt cho phép lưu. Lỗi lưu lựa chọn MUST NOT ngăn sử dụng bộ chọn trong trang hiện tại.

#### Scenario: Khách truy cập lần đầu

- **WHEN** khách mở trang khi chưa lưu ngôn ngữ
- **THEN** nội dung và nút chọn hiển thị tiếng Việt; không gửi yêu cầu dịch

#### Scenario: Chuyển từ trang web vào trang quản trị

- **Trước đó** nhân viên đã chọn tiếng Anh
- **WHEN** nhân viên vào trang quản trị rồi tải lại
- **THEN** hệ thống tiếp tục dùng tiếng Anh mà không đổi đơn vị đang làm

#### Scenario: Giá trị lưu không hợp lệ hoặc không lưu được

- **WHEN** trình duyệt có mã ngôn ngữ không được hỗ trợ hoặc từ chối lưu lựa chọn
- **THEN** mã không hợp lệ được bỏ qua để dùng tiếng Việt; thao tác chọn mới vẫn hoạt động trong trang hiện tại

### Requirement: Bộ chọn theo mẫu và dùng được bằng bàn phím

Bộ chọn MUST có nút gọn, danh sách cuộn, tên ngôn ngữ bản địa, mã ngắn và dấu tích ở dòng đang chọn. Bộ chọn MUST hoạt động trên màn hình hẹp, bằng chuột, cảm ứng và bàn phím; MUST cho phép đóng bằng `Esc` hoặc bấm ra ngoài.

#### Scenario: Chọn bằng bàn phím

- **WHEN** người dùng mở danh sách, di chuyển bằng phím mũi tên và nhấn `Enter`
- **THEN** ngôn ngữ được chọn, bảng đóng, tiêu điểm trở về nút mở và nút phản ánh lựa chọn mới

#### Scenario: Màn hình điện thoại

- **WHEN** mở bộ chọn ở chiều rộng 390 điểm ảnh
- **THEN** bảng không tràn ngang màn hình và có thể cuộn tới ngôn ngữ cuối

### Requirement: Chỉ cung cấp ngôn ngữ dịch được

Hệ thống MUST chỉ bật các ngôn ngữ trong danh sách cấu hình có bảng dịch giao diện. Thiếu đường dịch tự động cho ngôn ngữ đó MUST chỉ làm đoạn dài giữ tiếng Việt, không chặn chọn ngôn ngữ. Danh sách MUST luôn có tiếng Việt. Các biến thể khu vực MUST NOT được trình bày như có bản dịch riêng nếu không có bảng dịch riêng.

#### Scenario: Thiếu bảng dịch

- **WHEN** một ngôn ngữ có trong cấu hình nhưng chưa có bảng dịch giao diện
- **THEN** người dùng không thể chọn ngôn ngữ đó; tiếng Việt vẫn dùng được

#### Scenario: Có bảng dịch nhưng thiếu mô hình dịch tự động

- **WHEN** một ngôn ngữ có bảng dịch nhưng dịch vụ không có đường dịch tự động cho nó
- **THEN** người dùng vẫn chọn được; nhãn dịch theo bảng, đoạn dài giữ tiếng Việt và trang báo chưa dịch hết

### Requirement: Dịch giao diện bằng bảng soạn sẵn, nội dung dài bằng dịch tự động

Hệ thống MUST dịch chữ giao diện (nhãn, điều hướng, nút, thông báo) bằng bảng dịch soạn sẵn của ngôn ngữ được chọn. Đoạn chữ ngắn (dưới 8 âm tiết) không có trong bảng MUST giữ tiếng Việt và MUST NOT được gửi đi dịch tự động. Đoạn chữ dài (từ 8 âm tiết) không có trong bảng MUST được dịch tự động. Dịch MUST giữ cấu trúc liên kết, nút và định dạng bài viết. Văn bản rỗng hoặc chỉ gồm ký hiệu MUST NOT tạo yêu cầu dịch không cần thiết.

#### Scenario: Nhãn có trong bảng dịch

- **WHEN** khách chọn tiếng Anh trên trang có nhãn "Giỏ hàng" đã có trong bảng
- **THEN** nhãn hiện bản dịch của bảng và không có yêu cầu dịch tự động cho nhãn đó

#### Scenario: Nhãn ngắn chưa có trong bảng

- **WHEN** trang có một nhãn ngắn hoặc tên sản phẩm không có trong bảng
- **THEN** chữ đó giữ tiếng Việt, không được gửi đi dịch tự động và không làm trang báo lỗi dịch

#### Scenario: Xem mô tả sản phẩm và bài viết

- **WHEN** khách chọn tiếng Anh rồi mở trang có mô tả hoặc bài viết dài
- **THEN** đoạn dài được dịch tự động; liên kết và định dạng vẫn hoạt động

#### Scenario: Dịch tự động ngừng hoạt động

- **WHEN** khách chọn tiếng Anh lúc dịch vụ dịch tự động không phản hồi
- **THEN** nhãn có trong bảng vẫn được dịch; đoạn dài giữ tiếng Việt và trang báo chưa dịch hết

#### Scenario: Danh sách rỗng

- **WHEN** bộ lọc không trả về sản phẩm
- **THEN** thông báo không có kết quả được dịch theo bảng và bộ chọn vẫn dùng được

### Requirement: Bảng dịch được rà soát

Mỗi ngôn ngữ ngoài tiếng Việt MUST có bảng dịch chữ giao diện lưu trong kho mã, khóa là chữ tiếng Việt và giá trị là bản dịch. Bảng MUST được người có thẩm quyền duyệt trước khi bật cho người dùng. Thiếu mục trong bảng MUST NOT làm hỏng trang. Bảng MUST NOT chứa dữ liệu của người dùng hoặc của bản ghi nghiệp vụ riêng tư.

#### Scenario: Bổ sung mục còn thiếu

- **WHEN** người làm phát hiện một nhãn giao diện còn hiện tiếng Việt ở ngôn ngữ đã chọn
- **THEN** có cách liệt kê các chữ thiếu bảng trên trang để bổ sung vào bảng của ngôn ngữ đó

### Requirement: Giữ nguyên dữ liệu và giá trị biểu mẫu

Dịch MUST chỉ thay đổi phần hiển thị, MUST NOT sửa dữ liệu nghiệp vụ, tên riêng được đánh dấu giữ nguyên, mã hàng, mã chứng từ, số tiền, số lượng, thông tin liên hệ hoặc giá trị người dùng đang nhập. Nội dung trong vùng soạn thảo MUST giữ nguyên bản gốc; các nhãn bên ngoài vùng soạn vẫn được dịch.

#### Scenario: Đổi ngôn ngữ khi đang nhập

- **Trước đó** nhân viên đã nhập tên sản phẩm, giá và nội dung mô tả nhưng chưa lưu
- **WHEN** nhân viên đổi ngôn ngữ rồi lưu
- **THEN** biểu mẫu giữ giá trị đã nhập và máy chủ nhận đúng các giá trị đó

#### Scenario: Nhãn có kèm số liệu

- **WHEN** dịch một dòng trạng thái có số tiền hoặc số lượng
- **THEN** chữ được dịch nhưng số liệu và đơn vị tiền hiển thị giữ nguyên

### Requirement: Cập nhật nội dung động và quay về bản gốc

Hệ thống MUST tiếp tục dịch chữ mới sau lọc, phân trang, mở hộp thoại hoặc thông báo động. Khi quay về tiếng Việt, hệ thống MUST khôi phục nội dung gốc hiện hành. Kết quả dịch cũ MUST NOT ghi đè lên nội dung mới hoặc ngôn ngữ vừa chọn.

#### Scenario: Lọc hàng khi đang dùng tiếng Pháp

- **WHEN** khách thay bộ lọc và nhận danh sách sản phẩm mới
- **THEN** chữ mới được dịch sang tiếng Pháp, các nút vẫn hoạt động và giỏ hàng được giữ nguyên

#### Scenario: Đổi lựa chọn khi dịch chưa xong

- **WHEN** người dùng chọn tiếng Anh rồi lập tức quay về tiếng Việt trước khi phản hồi dịch tới
- **THEN** trang giữ tiếng Việt và bỏ qua phản hồi tiếng Anh đến muộn

#### Scenario: Nội dung thay đổi sau khi đã dịch

- **WHEN** dữ liệu mới thay thế một đoạn đã dịch rồi người dùng chọn tiếng Việt
- **THEN** trang hiện bản gốc của dữ liệu mới, không khôi phục dữ liệu cũ

### Requirement: Lỗi dịch không chặn công việc

Hệ thống MUST thể hiện trạng thái đang dịch, hoàn tất hoặc chưa dịch hết. Khi dịch thất bại, hệ thống MUST giữ bản gốc cho phần chưa dịch và cung cấp thao tác thử lại hoặc quay về tiếng Việt. Lỗi dịch MUST NOT chặn đăng nhập, mua hàng, lưu biểu mẫu hay kiểm tra quyền.

#### Scenario: Dịch vụ ngừng hoạt động

- **WHEN** người dùng chọn ngôn ngữ khác trong lúc dịch vụ không phản hồi
- **THEN** trang vẫn dùng được, báo chưa dịch được, cho thử lại và không báo dịch thành công

#### Scenario: Chỉ một nhóm nội dung lỗi

- **WHEN** một phần văn bản dịch thành công nhưng phần còn lại thất bại
- **THEN** trang báo chưa dịch hết, giữ bản gốc ở phần lỗi và không lặp yêu cầu vô hạn

### Requirement: Không có phí dịch vụ hoặc tự chuyển sang dịch vụ trả tiền

Phần dịch tự động MUST vận hành bằng phần mềm tự chạy, không yêu cầu mua khóa dịch hoặc trả phí theo lượng chữ. Khi hết tài nguyên hoặc dịch lỗi, hệ thống MUST NOT gọi sang dịch vụ tính phí hay tự đăng ký gói dùng thử. Điều kiện vận hành MUST nêu rõ nhu cầu tài nguyên máy chủ.

#### Scenario: Dịch tự chạy bị quá tải

- **WHEN** dịch vụ từ chối xử lý do quá tải
- **THEN** hệ thống trả trạng thái thử lại hoặc hiển thị bản gốc, không gọi dịch vụ trả tiền thay thế

### Requirement: Giữ phạm vi quyền và bảo vệ nội dung nội bộ

Chức năng dịch MUST NOT mở rộng quyền đọc bản ghi hoặc thay đổi đơn vị hoạt động. Nội dung nội bộ MUST chỉ được xử lý trên hạ tầng tự vận hành; bộ nhớ đệm MUST cách ly theo ngữ cảnh truy cập. Người không có quyền MUST NOT lấy nội dung bằng cách yêu cầu bản dịch của một mã bản ghi.

#### Scenario: Truy cập ngoài phạm vi đơn vị

- **WHEN** nhân viên đang dùng ngôn ngữ khác mở thẳng bản ghi ngoài phạm vi đơn vị
- **THEN** kiểm tra quyền hiện có vẫn từ chối; chức năng dịch không cung cấp nội dung hoặc bản dịch của bản ghi đó

#### Scenario: Đổi tài khoản trên cùng trình duyệt

- **WHEN** nhân viên đăng xuất và người khác đăng nhập
- **THEN** có thể giữ lựa chọn ngôn ngữ nhưng không khôi phục bản dịch nội dung nội bộ của tài khoản trước

### Requirement: Giới hạn yêu cầu và xử lý dữ liệu dịch an toàn

Điểm nhận yêu cầu dịch MUST kiểm tra ngôn ngữ, kiểu dữ liệu, kích thước và tần suất; MUST từ chối yêu cầu không hợp lệ. Nội dung trả về MUST chỉ được dùng làm chữ hiển thị, không thực thi như mã hoặc ghi đè lên thuộc tính điều khiển hành vi.

#### Scenario: Yêu cầu sai hoặc quá lớn

- **WHEN** gửi mã ngôn ngữ lạ, cấu trúc không đúng hoặc nội dung vượt giới hạn
- **THEN** yêu cầu bị từ chối trước khi gọi dịch vụ dịch, không làm thay đổi dữ liệu ứng dụng

#### Scenario: Bản dịch chứa ký hiệu HTML

- **WHEN** phản hồi dịch chứa thẻ HTML hoặc đoạn mã
- **THEN** giao diện hiển thị chúng như văn bản và không tạo phần tử thực thi
