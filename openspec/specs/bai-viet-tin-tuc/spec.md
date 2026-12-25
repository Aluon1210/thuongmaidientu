# Bài viết và tin tức

## Purpose

Quy định việc soạn, đăng, hẹn giờ, bỏ vào thùng rác tin tức và trang tĩnh, và giữ cho nội dung hiện ra trang web an toàn.

## Requirements

### Requirement: Soạn tin tức và trang tĩnh
Hệ thống MUST lưu tin tức và trang tĩnh với tiêu đề, đường dẫn không trùng (kể cả với bài trong thùng rác), nội dung, ảnh đại diện và người viết. Xem cần quyền; tạo, sửa, xóa, khôi phục MUST cần thêm việc đang làm ở đơn vị gốc.

#### Scenario: Không có quyền
- **WHEN** nhân viên không được cấp quyền bài viết mở danh sách bài
- **THEN** bị từ chối

#### Scenario: Xóa và khôi phục
- **WHEN** xóa một bài rồi khôi phục
- **THEN** bài nằm trong thùng rác, giữ đường dẫn, rồi trở lại như cũ

### Requirement: Đăng và hẹn giờ
Bài MUST có trạng thái bản nháp, chờ duyệt, đã đăng như sản phẩm. Chỉ bài đã đăng, đã đến giờ và không nằm trong thùng rác MUST được coi là đang hiện.

#### Scenario: Hẹn giờ
- **WHEN** bài đã đăng có thời điểm đăng ở tương lai
- **THEN** chưa hiện, đến giờ thì tự hiện

### Requirement: Nội dung an toàn khi hiện
Nội dung đưa ra trang web MUST được lọc, không còn mã chạy được.

#### Scenario: Chèn mã lạ
- **WHEN** nội dung có thẻ `script`, thuộc tính sự kiện hoặc liên kết `javascript:`
- **THEN** các phần đó bị bỏ, định dạng và ảnh thường vẫn còn

### Requirement: Giữ ảnh đang chèn trong bài
Ảnh trong kho đang được chèn vào nội dung một bài, kể cả bài trong thùng rác, MUST NOT xóa được.

#### Scenario: Xóa ảnh đang chèn
- **WHEN** xóa ảnh mà nội dung bài còn đường dẫn tới ảnh đó
- **THEN** bị chặn

### Requirement: Chuyên mục tin tức
Hệ thống MUST cho đặt chuyên mục theo quan hệ cha – con nhiều cấp, đường dẫn không trùng, và MUST không cho một chuyên mục làm cha của chính nó hay của cấp trên nó. Một tin tức MUST chọn được nhiều chuyên mục; trang tĩnh không có chuyên mục.

#### Scenario: Chọn cha thành vòng
- **WHEN** đặt chuyên mục cha là chính nó hoặc một chuyên mục con cháu của nó
- **THEN** bị từ chối

#### Scenario: Một bài nhiều chuyên mục
- **WHEN** soạn một tin tức và chọn hai chuyên mục
- **THEN** bài thuộc cả hai

### Requirement: Không xóa chuyên mục đang dùng
Hệ thống MUST không xóa chuyên mục còn chuyên mục con hoặc còn bài viết, kể cả bài trong thùng rác, và MUST nói lý do.

#### Scenario: Còn bài trong thùng rác
- **WHEN** xóa chuyên mục chỉ còn bài nằm trong thùng rác
- **THEN** không xóa được và thấy lý do

### Requirement: Chỉ tin đang hiện ra trang web
Truy vấn tin cho trang web MUST chỉ trả bài loại tin tức đã đăng, đã đến giờ và không ở trong thùng rác, mới nhất trước. Trang của một chuyên mục MUST gồm cả bài của các chuyên mục con.

#### Scenario: Mở thẳng bài chưa được hiện
- **WHEN** khách mở đường dẫn của bản nháp, bài chờ duyệt, bài chưa đến giờ, bài trong thùng rác hoặc trang tĩnh
- **THEN** báo không tìm thấy

#### Scenario: Đến giờ hẹn
- **WHEN** giờ đăng đã qua
- **THEN** bài có trong danh sách, không cần thao tác gì thêm

#### Scenario: Chuyên mục cha
- **WHEN** xem chuyên mục có bài ở chuyên mục con
- **THEN** bài đó hiện một lần

### Requirement: Trang tin tức cho khách

Trang web MUST cho khách xem danh sách tin mới nhất trước có phân trang, tin theo chuyên mục và từng bài, có liên kết "Tin tức" ở đầu trang và tin mới ở trang chủ. Bài chưa được hiện MUST NOT xem được, kể cả khi mở thẳng đường dẫn.

#### Scenario: Xem danh sách và bài

- **WHEN** khách mở "Tin tức" rồi chọn một bài
- **THEN** thấy tiêu đề, giờ đăng theo giờ cửa hàng và nội dung đã lọc

#### Scenario: Bài chưa được hiện

- **WHEN** khách mở thẳng đường dẫn bản nháp, bài chờ duyệt, bài chưa đến giờ hoặc bài trong thùng rác
- **THEN** trang báo không tìm thấy

#### Scenario: Chưa có tin

- **WHEN** chưa có bài nào được hiện
- **THEN** trang chủ không có khối tin, trang danh sách báo chưa có tin

### Requirement: Kéo thả sắp xếp khối nội dung trực quan

Bộ soạn MUST cho kéo thả đổi thứ tự khối đoạn văn, tiêu đề, ảnh đứng riêng và danh sách bằng tay nắm nhìn thấy được, có dấu vị trí thả. Thao tác MUST di chuyển nội dung thật, hoàn tác và làm lại được. Thứ tự MUST được giữ sau khi lưu, mở lại và xuất bản. Trên thiết bị cảm ứng hoặc khi dùng bàn phím MUST có nút chuyển lên/xuống tương đương.

#### Scenario: Đổi thứ tự các loại khối

- **WHEN** người viết tạo tiêu đề, ba đoạn, ảnh đứng riêng và danh sách rồi kéo ảnh lên trước đoạn đầu, kéo danh sách xuống cuối
- **THEN** thấy đúng thứ tự mới, không mất hoặc nhân đôi khối; lưu rồi mở lại và xem trước vẫn giữ thứ tự đó

#### Scenario: Thả không hợp lệ và hoàn tác

- **WHEN** kéo khối ra ngoài vùng soạn, nhấn thoát để hủy hoặc thả vào vị trí không hợp lệ
- **THEN** nội dung giữ nguyên và không mất chữ
- **Và** sau lần di chuyển hợp lệ, hoàn tác trả lại thứ tự cũ và làm lại khôi phục thứ tự mới

#### Scenario: Thao tác không dùng chuột

- **WHEN** người dùng bàn phím hoặc điện thoại chọn một khối rồi chuyển lên/xuống
- **THEN** khối di chuyển tương đương kéo thả, tiêu điểm theo khối và thao tác vẫn hoàn tác được

### Requirement: Định dạng chữ và soạn tiếng Việt liền mạch

Bộ soạn MUST hỗ trợ đậm, nghiêng, gạch chân, gạch ngang, tiêu đề cấp 2–3, danh sách, trích dẫn, liên kết, căn lề, màu chữ và tô nền. Bôi chọn rồi định dạng MUST giữ đúng vùng chọn; gõ tiếng Việt bằng bộ gõ thông dụng MUST không mất dấu, lặp chữ hoặc nhảy con trỏ do cập nhật biểu mẫu. Định dạng an toàn MUST được giữ khi lưu và hiện ra trang.

#### Scenario: Định dạng rồi sửa tiếp

- **WHEN** bôi chọn một cụm từ tiếng Việt để in đậm, đổi màu, gắn liên kết rồi gõ tiếp ở giữa đoạn
- **THEN** chỉ vùng chọn mang định dạng đã chọn, dấu tiếng Việt và vị trí con trỏ vẫn đúng; hoàn tác/làm lại hoạt động

#### Scenario: Dán văn bản có định dạng

- **WHEN** dán nội dung nhiều đoạn, tiêu đề và danh sách từ Word hoặc Google Docs
- **THEN** giữ cấu trúc và các định dạng được hỗ trợ, loại nội dung không an toàn, không chèn ảnh bên ngoài kho trái quy tắc dự án

#### Scenario: Soạn bài dài

- **WHEN** gõ liên tục và định dạng một bài thử khoảng 2.000 từ tiếng Việt cùng sáu ảnh
- **THEN** thanh công cụ vẫn dùng được khi cuộn, không tải lại bộ soạn hoặc gửi yêu cầu máy chủ cho mỗi phím, không mất chữ hoặc nhảy con trỏ

### Requirement: Điều chỉnh ảnh trong nội dung

Người viết MUST chèn ảnh từ kho vào vị trí con trỏ, đặt văn bản thay thế, kéo đổi kích thước giữ tỷ lệ và đổi vị trí khối chứa ảnh. Kích thước và mô tả ảnh MUST còn sau khi lưu rồi mở lại; ảnh trên điện thoại MUST không vượt chiều rộng nội dung. Ảnh đang dùng MUST tiếp tục được bảo vệ khỏi xóa.

#### Scenario: Chèn và đổi kích thước ảnh

- **WHEN** đặt con trỏ giữa hai đoạn, chèn ảnh từ kho, đổi văn bản thay thế và kéo góc ảnh để thu nhỏ
- **THEN** ảnh ở đúng vị trí, không méo; lưu rồi mở lại vẫn giữ kích thước và mô tả, trang công khai hiển thị tương ứng

### Requirement: Màn hình biên tập bài viết hai cột

Màn hình soạn và sửa bài MUST có cột chính gồm tiêu đề, đường dẫn, nội dung và SEO; cột phụ gồm Đăng, chuyên mục và ảnh đại diện. Màn hình hẹp MUST xếp một cột và thao tác được bằng bàn phím. Nội dung có định dạng và ảnh chèn MUST được giữ khi lưu rồi mở lại.

#### Scenario: Soạn trên điện thoại

- **WHEN** người có quyền tạo bài mở màn hình soạn ở chiều rộng 375 điểm ảnh
- **THEN** thấy các trường và nút lưu trong một cột, không phải cuộn ngang để thao tác

#### Scenario: Kho chưa có ảnh hoặc chuyên mục

- **WHEN** mở bộ chọn khi kho ảnh hoặc danh sách chuyên mục trống
- **THEN** thấy thông báo chưa có dữ liệu và có thể tiếp tục lưu bài không có ảnh hoặc chuyên mục

#### Scenario: Lưu và mở lại

- **WHEN** lưu bài có nội dung định dạng, ảnh chèn, ảnh đại diện và hai chuyên mục rồi mở lại
- **THEN** toàn bộ nội dung và các lựa chọn vẫn còn; trang tĩnh không có chuyên mục

### Requirement: Nút lưu phản ánh trạng thái xuất bản

Hệ thống MUST có các thao tác lưu nháp, lưu chờ duyệt, đăng, hẹn giờ và cập nhật, tuân theo quyền bài viết hiện hành. Bài, chuyên mục, SEO và địa chỉ MUST được lưu trọn vẹn hoặc không ghi gì. Lưu thất bại MUST giữ dữ liệu đã nhập và không khiến lần lưu nháp tiếp theo vô tình đăng bài.

#### Scenario: Đăng hoặc hẹn giờ

- **WHEN** người có quyền ghi ở đơn vị gốc bấm Đăng với giờ trống hoặc Hẹn giờ đăng với giờ Việt Nam ở tương lai
- **THEN** bài được lưu với thông báo đúng kết quả; bài hẹn giờ chưa xuất hiện công khai trước giờ đã chọn

#### Scenario: Dữ liệu sai hoặc đang gửi

- **WHEN** bấm lưu khi đường dẫn sai, tiêu đề trống, nội dung vượt giới hạn hoặc địa chỉ đã được bài khác dùng
- **THEN** thấy lỗi tại trường liên quan, giữ nội dung đang soạn và không có dữ liệu ghi dở dang
- **Và** trong lúc gửi, nút thể hiện đang xử lý và không gửi lặp

#### Scenario: Chuyển sang đơn vị không có quyền ghi

- **WHEN** nhân viên đang soạn bài chuyển sang đơn vị không có quyền ghi rồi gọi trực tiếp thao tác lưu
- **THEN** máy chủ từ chối và không thay đổi bài, SEO, chuyên mục hay địa chỉ

### Requirement: Xem trước tin tức đã lưu

Người có quyền sửa bài MUST xem trước được tin tức đã lưu mà không cần xuất bản. Đường dẫn xem trước MUST kiểm tra đăng nhập và quyền sửa trong ngữ cảnh đơn vị hiện hành, trả chỉ dẫn không lập chỉ mục và không lưu đệm dùng chung. Xem trước MUST không đổi trạng thái bài, không vào sơ đồ trang và chỉ hiển thị nội dung đã lưu.

#### Scenario: Xem trước bản nháp

- **WHEN** người có quyền sửa mở xem trước một tin tức bản nháp đã lưu
- **THEN** thấy nội dung đã lọc và nhãn xem trước, nhận `X-Robots-Tag: noindex` cùng `Cache-Control: private, no-store`
- **Và** địa chỉ công khai của bài vẫn báo không tìm thấy

#### Scenario: Chưa lưu hoặc có thay đổi chưa lưu

- **WHEN** bài chưa được tạo hoặc người dùng đã sửa dữ liệu sau lần lưu gần nhất
- **THEN** màn hình nhắc lưu trước; việc xem trước không tự ghi hoặc công khai thay đổi

#### Scenario: Mở thẳng xem trước khi thiếu quyền

- **WHEN** khách chưa đăng nhập hoặc nhân viên thiếu quyền sửa mở thẳng đường dẫn xem trước
- **THEN** khách được đưa tới đăng nhập, nhân viên bị từ chối và không nhận nội dung bài

#### Scenario: Bài đã xóa hoặc là trang tĩnh

- **WHEN** mở xem trước tin trong thùng rác hoặc nội dung loại trang tĩnh
- **THEN** nhận thông báo không tìm thấy

### Requirement: Giữ địa chỉ bài viết khi đổi đường dẫn

Địa chỉ hiện hành và địa chỉ đã dùng của bài MUST được giữ cho chính bài đó, kể cả trong thùng rác; bài khác MUST NOT sử dụng lại. Địa chỉ cũ MUST chuyển hướng `301` một bước tới địa chỉ hiện hành theo tên miền cấu hình chỉ khi đích là tin tức đang công khai. Sơ đồ trang và địa chỉ chuẩn MUST chỉ dùng địa chỉ hiện hành.

#### Scenario: Đổi nhiều lần hoặc dùng lại địa chỉ của chính bài

- **WHEN** đổi đường dẫn bài đang đăng từ A sang B rồi C
- **THEN** cả A và B chuyển hướng `301` thẳng tới C, không qua địa chỉ trung gian
- **Và** nếu chính bài đổi từ C về A thì B và C trỏ thẳng tới A, không có vòng lặp

#### Scenario: Đích không còn công khai

- **WHEN** khách mở địa chỉ cũ của bài đã chuyển thành nháp, chờ duyệt, hẹn giờ chưa tới, thùng rác hoặc trang tĩnh
- **THEN** nhận không tìm thấy và không có chuyển hướng tiết lộ địa chỉ mới

#### Scenario: Hai người cùng chọn một địa chỉ

- **WHEN** hai bài cùng được lưu với một địa chỉ, hoặc một bài dùng địa chỉ cũ của bài khác
- **THEN** chỉ một bài được giữ địa chỉ đó; thao tác xung đột báo lỗi và không để lại bài hay SEO ghi dở dang

#### Scenario: Bài có trước khi nâng cấp

- **WHEN** mở bài cũ sau khi nâng cấp rồi đổi đường dẫn lần đầu
- **THEN** địa chỉ hiện hành vẫn hoạt động, sau lần đổi địa chỉ cũ chuyển hướng đúng và không thay đổi nội dung bài
