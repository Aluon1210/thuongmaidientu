# Nội dung trang web

## Purpose

Lưu nội dung của trang web: bài viết và trang tĩnh, chuyên mục, bình luận có duyệt và kho ảnh dùng chung.

## Requirements

### Requirement: Bài viết và trang tĩnh chung một nơi lưu

Hệ thống MUST lưu tin tức và trang tĩnh là bài viết, phân biệt bằng loại `bai_viet` (tin tức) hoặc `trang` (trang tĩnh). Bài viết mới MUST mặc định là loại `bai_viet`. Mỗi bài viết MUST có tiêu đề, người viết và đường dẫn; nội dung có thể để trống khi còn là bản nháp.

#### Scenario: Tạo trang Chính sách đổi trả

- **WHEN** văn phòng tạo bài viết loại `trang` tiêu đề "Chính sách đổi trả"
- **THEN** hệ thống lưu bài viết đó với loại `trang`

#### Scenario: Tạo bài không ghi loại

- **WHEN** văn phòng tạo bài viết mà không chọn loại
- **THEN** bài viết có loại `bai_viet`

### Requirement: Đường dẫn bài viết không trùng

Mỗi bài viết MUST có đường dẫn không trùng với mọi bài viết khác, kể cả trang tĩnh và bài trong thùng rác.

#### Scenario: Trùng đường dẫn

- **Trước đó** đã có bài viết đường dẫn "khai-truong-cua-hang-a01"
- **WHEN** lưu thêm bài viết cùng đường dẫn đó
- **THEN** cơ sở dữ liệu từ chối bản ghi thứ hai

#### Scenario: Bài trong thùng rác vẫn giữ đường dẫn

- **Trước đó** bài viết đường dẫn "gioi-thieu" đã vào thùng rác
- **WHEN** lưu bài viết mới cùng đường dẫn "gioi-thieu"
- **THEN** cơ sở dữ liệu từ chối bản ghi mới

### Requirement: Trạng thái đăng và hẹn giờ

Bài viết MUST có trạng thái `ban_nhap`, `cho_duyet` hoặc `da_dang`, mặc định `ban_nhap`, và thời điểm đăng. Bài viết MUST chỉ hiện trên trang web khi trạng thái là `da_dang`, thời điểm đăng không muộn hơn hiện tại và bài chưa vào thùng rác. Bài `da_dang` có thời điểm đăng ở tương lai là bài hẹn giờ.

#### Scenario: Bản nháp không hiện

- **WHEN** văn phòng lưu bài viết mà không chọn trạng thái
- **THEN** bài viết có trạng thái `ban_nhap` và không hiện trên trang web

#### Scenario: Hẹn giờ đăng

- **Trước đó** bài viết có trạng thái `da_dang` và thời điểm đăng 08:00 ngày 01/01/2027
- **WHEN** khách mở trang tin tức lúc 07:59 ngày 01/01/2027
- **THEN** bài viết chưa hiện
- **Và** từ 08:00 ngày đó bài viết hiện mà không cần ai thao tác thêm

### Requirement: Thùng rác cho bài viết

Xóa bài viết MUST chuyển bài vào thùng rác: bài không hiện trên trang web và có thể khôi phục. Xóa hẳn khỏi thùng rác MUST xóa luôn bình luận và liên kết chuyên mục của bài đó.

#### Scenario: Khôi phục bài từ thùng rác

- **Trước đó** bài viết đã vào thùng rác
- **WHEN** văn phòng khôi phục bài viết
- **THEN** bài viết trở lại với trạng thái, chuyên mục và bình luận như trước khi xóa

#### Scenario: Xóa hẳn bài viết

- **Trước đó** bài viết có hai bình luận và thuộc một chuyên mục
- **WHEN** bài viết bị xóa hẳn
- **THEN** cả hai bình luận và liên kết chuyên mục của bài không còn
- **Và** chuyên mục vẫn còn

### Requirement: Người viết bài

Mỗi bài viết MUST ghi người viết là một tài khoản nhân viên. Cơ sở dữ liệu MUST chặn xóa tài khoản đang là người viết của một bài viết; nhân viên nghỉ việc thì tắt tài khoản.

#### Scenario: Xóa tài khoản người viết

- **Trước đó** nhân viên A là người viết của một bài viết
- **WHEN** xóa tài khoản của A
- **THEN** cơ sở dữ liệu từ chối việc xóa

### Requirement: Chuyên mục phân cấp, một bài nhiều chuyên mục

Chuyên mục MUST có tên, đường dẫn không trùng và có thể có chuyên mục cha. Một bài viết MUST thuộc được nhiều chuyên mục, mỗi chuyên mục chỉ một lần. Cơ sở dữ liệu MUST chặn xóa chuyên mục còn bài viết hoặc còn chuyên mục con.

#### Scenario: Bài thuộc hai chuyên mục

- **WHEN** văn phòng gắn bài "Giảm giá khai trương A01" vào chuyên mục "Khuyến mãi" và "Tin cửa hàng"
- **THEN** bài viết hiện trong cả hai chuyên mục

#### Scenario: Gắn trùng chuyên mục

- **Trước đó** bài viết đã thuộc chuyên mục "Khuyến mãi"
- **WHEN** gắn bài viết vào "Khuyến mãi" thêm lần nữa
- **THEN** cơ sở dữ liệu từ chối liên kết thứ hai

#### Scenario: Xóa chuyên mục còn bài

- **Trước đó** chuyên mục "Khuyến mãi" còn một bài viết
- **WHEN** xóa chuyên mục "Khuyến mãi"
- **THEN** cơ sở dữ liệu từ chối việc xóa

#### Scenario: Trùng đường dẫn chuyên mục

- **Trước đó** đã có chuyên mục đường dẫn "khuyen-mai"
- **WHEN** lưu thêm chuyên mục cùng đường dẫn đó
- **THEN** cơ sở dữ liệu từ chối bản ghi thứ hai

### Requirement: Bình luận bài viết có duyệt

Bình luận MUST thuộc một bài viết và mặc định ở trạng thái `cho_duyet`. Chỉ bình luận `da_duyet` MUST hiện trên trang web; `thu_rac` đánh dấu thư rác. Cửa hàng MUST trả lời được mỗi bình luận một lần, có ghi thời điểm trả lời. Bình luận MUST lưu họ tên người gửi; khách có tài khoản thì gắn tài khoản, khách vãng lai thì lưu thêm email. Xóa tài khoản MUST giữ lại bình luận với họ tên đã lưu. Trang tĩnh MUST không nhận bình luận.

#### Scenario: Khách vãng lai bình luận

- **WHEN** khách không đăng nhập gửi bình luận kèm họ tên và email dưới một bài viết
- **THEN** bình luận được lưu với trạng thái `cho_duyet` và chưa hiện trên trang web

#### Scenario: Cửa hàng trả lời

- **Trước đó** bình luận của khách đã được duyệt
- **WHEN** nhân viên nhập câu trả lời
- **THEN** câu trả lời và thời điểm trả lời được lưu cùng bình luận

#### Scenario: Khách xóa tài khoản

- **Trước đó** khách có tài khoản đã có bình luận được duyệt
- **WHEN** khách xóa tài khoản trang web
- **THEN** bình luận vẫn còn và hiện họ tên đã lưu, không còn gắn tài khoản

### Requirement: Kho ảnh dùng chung

Mọi ảnh tải lên MUST được lưu vào một kho ảnh chung. Khi gắn ảnh cho sản phẩm, biến thể hoặc bài viết, người dùng MUST chọn được ảnh có sẵn trong kho hoặc tải ảnh mới; ảnh mới tải lên cũng vào kho. Một ảnh trong kho MUST dùng được cho nhiều sản phẩm, biến thể và bài viết cùng lúc. Mỗi ảnh MUST lưu được chữ mô tả ảnh (văn bản thay thế) cho người khiếm thị và công cụ tìm kiếm.

#### Scenario: Dùng lại ảnh có sẵn

- **Trước đó** kho có ảnh "banner-tet.jpg" đã tải lên khi soạn một bài viết
- **WHEN** văn phòng chọn ảnh đại diện cho bài viết khác
- **THEN** văn phòng chọn được "banner-tet.jpg" từ kho mà không phải tải lại

#### Scenario: Tải ảnh mới khi đang soạn

- **WHEN** văn phòng tải ảnh mới lên trong lúc chọn ảnh đại diện cho bài viết
- **THEN** ảnh được lưu vào kho và gắn làm ảnh đại diện của bài viết đó

#### Scenario: Ảnh đại diện bài viết

- **WHEN** văn phòng chọn một ảnh trong kho làm ảnh đại diện cho bài viết
- **THEN** bài viết lưu ảnh đó làm ảnh đại diện; mỗi bài viết có tối đa một ảnh đại diện

### Requirement: Album ảnh trong kho

Ảnh trong kho MUST xếp được vào album để dễ tìm, mỗi ảnh thuộc tối đa một album; ảnh chưa xếp thì không thuộc album nào. Album chỉ dùng trong trang quản trị, khách trên trang web không thấy. Xóa album MUST giữ lại các ảnh trong kho, các ảnh đó không còn thuộc album nào.

#### Scenario: Xếp ảnh vào album

- **WHEN** văn phòng chuyển ảnh "khai-truong-a01.jpg" vào album "Khai trương"
- **THEN** ảnh thuộc album "Khai trương" và chỉ thuộc album đó

#### Scenario: Xóa album

- **Trước đó** album "Khai trương" có ba ảnh
- **WHEN** văn phòng xóa album "Khai trương"
- **THEN** ba ảnh vẫn còn trong kho và không thuộc album nào

### Requirement: Không xóa ảnh đang dùng

Cơ sở dữ liệu MUST chặn xóa ảnh đang là ảnh đại diện của sản phẩm hoặc bài viết, ảnh của biến thể, hoặc nằm trong bộ ảnh của sản phẩm. Ảnh chèn trong nội dung bài viết không được tính là đang dùng.

#### Scenario: Xóa ảnh đang làm ảnh đại diện

- **Trước đó** ảnh "tai-nghe-x.jpg" là ảnh đại diện của sản phẩm "Tai nghe X"
- **WHEN** văn phòng xóa ảnh "tai-nghe-x.jpg" khỏi kho
- **THEN** cơ sở dữ liệu từ chối việc xóa

#### Scenario: Xóa ảnh không còn dùng

- **Trước đó** ảnh không gắn cho sản phẩm, biến thể hay bài viết nào
- **WHEN** văn phòng xóa ảnh đó khỏi kho
- **THEN** ảnh bị xóa
