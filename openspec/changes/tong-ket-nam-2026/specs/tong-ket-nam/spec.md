## Purpose

Quy định trang "Recap 2026" của trang bán hàng: ai vào được, mỗi cảnh cho khách làm gì, và số liệu mua sắm cả năm được tính thế nào.

## ADDED Requirements

### Requirement: Mục menu theo mùa

Từ 31/12/2026 đến hết 05/02/2027 theo giờ Việt Nam, đầu trang bán hàng MUST có mục "Recap 2026" dẫn tới trang tổng kết, thấy được cả trên điện thoại. Ngoài khoảng đó mục này MUST NOT hiện, và mở thẳng trang MUST báo không tìm thấy.

#### Scenario: Trong mùa

- **WHEN** khách mở trang chủ ngày 31/12/2026 trên điện thoại rộng 360 px
- **THEN** khách thấy mục "Recap 2026" ở đầu trang mà không phải cuộn ngang

#### Scenario: Hết mùa

- **WHEN** khách mở trang chủ ngày 06/02/2027
- **THEN** không còn mục "Recap 2026", và mở thẳng `/tong-ket-nam` thì báo không tìm thấy

### Requirement: Sảnh mười hai linh thú

Vào trang, cửa cung MUST mở ra một sảnh có đủ mười hai con giáp. Mỗi con có một đôi đứng hai bên lối đi, bên trái là nam, bên phải là nữ, hai mươi bốn bộ trang phục khác nhau, trên trời có pháo hoa. Khách MUST dừng, đi tiếp hoặc tới thẳng sân khấu được bất cứ lúc nào.

#### Scenario: Đi hết sảnh

- **WHEN** khách để trang tự đi hoặc tự vuốt tới cuối sảnh
- **THEN** khách gặp lần lượt đủ mười hai đôi, tên con giáp đang đứng gần hiện ở cuối màn hình

#### Scenario: Bỏ qua sảnh

- **WHEN** khách bấm "Tới sân khấu" khi mới vào
- **THEN** trang đưa khách tới sân khấu ngay

#### Scenario: Máy đặt giảm chuyển động

- **WHEN** khách dùng máy đang bật giảm chuyển động
- **THEN** các cảnh hiện đủ nội dung ở dạng đứng yên, trang không tự đi

### Requirement: Sân khấu chuyển giao và kéo rèm

Trên sân khấu, linh thú Ngọ 2026 và Mùi 2027 MUST đứng hai bên và Ngọ trao năm mới cho Mùi. Trao xong, khách MUST mở được rèm bằng cách kéo dây hoặc bấm nút, và cả hai cách MUST dùng được bằng bàn phím.

#### Scenario: Mở rèm bằng dây

- **Trước đó** Ngọ đã trao xong cho Mùi
- **WHEN** khách kéo dây xuống
- **THEN** rèm mở, tiết mục giật theo nhịp chạy, hết tiết mục thì các món đã mua nằm trên kệ sau rèm và phần tổng kết hiện bên dưới

#### Scenario: Ngón tay trượt nhẹ lúc bấm

- **WHEN** khách chạm nút mở rèm mà ngón tay làm trang nhích đi một chút
- **THEN** khách vẫn ở sân khấu và rèm vẫn mở; phải vuốt lùi hẳn mới quay ra sảnh

#### Scenario: Xoay điện thoại

- **WHEN** khách xoay điện thoại khi đang ở giữa sảnh hoặc trên sân khấu
- **THEN** khách vẫn ở đúng chỗ đang xem, không quay lại từ đầu

### Requirement: Tiết mục giật theo nhịp

Khi khách có món đã mua mở rèm, trang MUST diễn một tiết mục khoảng 11 giây, mỗi lần đổi hình rơi đúng vào một nhịp trống. Thứ tự MUST là: rèm mở hết, chữ "RECAP 2026", đếm 3, 2, 1 trong ba nhịp, Ngọ và Mùi lần lượt đưa ra các món đắt nhất kèm giá, tổng tiền cả năm, rồi các món xếp lên kệ. Khách MUST bỏ qua, tắt tiếng và xem lại được. Màn hình MUST NOT có vùng nào chớp quá ba lần trong một giây.

#### Scenario: Đúng thứ tự

- **WHEN** khách kéo rèm
- **THEN** rèm mở hết rồi mới hiện "RECAP 2026", tiếp theo là 3, 2, 1, mỗi số một nhịp, rồi mới tới các món
- **Và** trước lúc đó cửa cung, sảnh và sân khấu không ghi chữ "Recap 2026"

#### Scenario: Con số khớp phần tổng kết

- **WHEN** tiết mục hiện giá từng món, tổng tiền, số món và số đơn
- **THEN** các số đó bằng đúng các số của cùng năm ở phần tổng kết bên dưới

#### Scenario: Bỏ qua

- **WHEN** khách bấm "Bỏ qua" khi tiết mục đang diễn
- **THEN** hình và tiếng dừng ngay, các món đã nằm trên kệ, có nút "Xem lại" và "Xem từng món"

#### Scenario: Xem lại

- **WHEN** khách bấm "Xem lại"
- **THEN** tiết mục diễn lại từ đoạn mở rèm

#### Scenario: Tắt tiếng

- **WHEN** khách tắt tiếng rồi mở lại trang vào lúc khác trên cùng máy
- **THEN** tiết mục vẫn diễn đủ và không có tiếng cho tới khi khách bật lại

#### Scenario: Giảm chuyển động hoặc máy không vẽ được

- **WHEN** khách đang bật giảm chuyển động, hoặc trình duyệt không vẽ được tiết mục
- **THEN** rèm mở kiểu thường, các món hiện trên kệ, không có hình giật và không có tiếng

#### Scenario: Mua ít món

- **WHEN** khách chỉ có một đến ba món trong năm đang xem
- **THEN** tiết mục vẫn đủ các phần, các món thay nhau xuất hiện, không có thẻ trống và kệ được căn giữa

#### Scenario: Chưa có món nào để diễn

- **WHEN** người chưa đăng nhập hoặc khách chưa mua gì mở rèm
- **THEN** rèm mở kiểu thường, rồi hiện lời mời đăng nhập hoặc lời nhắn cho khách chưa mua món nào

#### Scenario: Rời sân khấu giữa chừng

- **WHEN** khách xoay điện thoại hoặc vuốt sang chỗ khác khi tiết mục đang diễn
- **THEN** hình và tiếng cùng dừng, các món đã nằm trên kệ

### Requirement: Màu của ngày xuân

Mọi cảnh MUST có nền sáng của buổi sớm mùa xuân: trời xanh, mây trắng, nắng vàng, kể cả khi khách đang chọn giao diện tối. Các cảnh MUST NOT dùng nền đỏ hoặc nền đen.

#### Scenario: Khách đang để giao diện tối

- **WHEN** khách đang để giao diện tối mở trang
- **THEN** các cảnh vẫn là ban ngày và chữ vẫn đọc rõ

### Requirement: Chỉ thấy số liệu của chính mình

Số liệu MUST chỉ gồm các đơn mà khách xem được ở trang "Đơn hàng đã mua": đơn trên trang web do tài khoản đặt, và mọi đơn của khách hàng đã xác minh số điện thoại gắn với tài khoản. Trang MUST NOT nhận mã khách hoặc mã tài khoản từ trình duyệt, và MUST NOT hiện giá vốn hay tên nhân viên.

#### Scenario: Hai khách khác nhau

- **WHEN** khách A và khách B cùng mở trang
- **THEN** mỗi người chỉ thấy món, số tiền và quà của mình

#### Scenario: Nhân viên từng lập đơn tại quầy

- **WHEN** một nhân viên mở trang bằng tài khoản của mình
- **THEN** các đơn người đó lập cho khách tại quầy không được tính

#### Scenario: Chưa đăng nhập

- **WHEN** người chưa đăng nhập vào trang và mở rèm
- **THEN** người đó xem được sảnh, sân khấu và lời cảm ơn; chỗ số liệu là lời mời đăng nhập, không có số nào

#### Scenario: Đăng nhập từ trang này

- **WHEN** người đó bấm "Đăng nhập" và đăng nhập xong
- **THEN** người đó quay lại đúng trang này, rèm đã mở và số liệu của mình đã hiện

### Requirement: Cách tính tổng kết

Tổng kết MUST chỉ tính đơn đã hoàn thành đến hết năm 2026 theo giờ Việt Nam, ở nước khách đang chọn, sau khi trừ số lượng và số tiền của hàng đã trả. Số tiền MUST là số khách thực trả và có ký hiệu tiền tệ. Hàng trả MUST được trừ vào tháng của đơn đã mua. Khách MUST lọc được theo từng năm có mua hàng hoặc xem tất cả.

#### Scenario: Đơn chưa giao xong

- **WHEN** khách có một đơn đang giao
- **THEN** đơn đó chưa có trong tổng kết

#### Scenario: Trả một phần

- **Trước đó** tháng 11/2026 khách mua hai chiếc, tháng 12/2026 trả một chiếc
- **WHEN** khách mở tổng kết năm 2026
- **THEN** món đó ghi một chiếc, tháng 11 chỉ tính tiền một chiếc, tháng 12 không bị trừ thành số âm

#### Scenario: Trả hết

- **WHEN** khách đã trả lại toàn bộ một món
- **THEN** món đó không nằm trong danh sách và không được xếp vào năm món đắt nhất

#### Scenario: Khách mua ở hai nước

- **WHEN** khách từng mua ở Việt Nam và ở Lào mở trang khi đang chọn Việt Nam
- **THEN** trang chỉ tính các đơn ở Việt Nam bằng đồng, không cộng với kíp

#### Scenario: Đổi năm

- **WHEN** khách đổi từ "Năm 2026" sang "Năm 2025"
- **THEN** danh sách món, năm món đắt nhất, số tiền từng tháng và các câu chuyện cùng đổi sang năm 2025

#### Scenario: Khách mua rất nhiều

- **WHEN** năm đang xem có hơn 60 dòng hàng
- **THEN** danh sách hiện 60 dòng gần nhất kèm đường tới "Đơn hàng đã mua", còn các con số vẫn tính đủ mọi dòng

### Requirement: Năm món đắt nhất

Trang MUST xếp năm sản phẩm có đơn giá lúc mua cao nhất, mỗi sản phẩm một lần, kèm ảnh và đơn giá đó. Cùng giá thì món mua gần đây hơn MUST đứng trước.

#### Scenario: Mua một món nhiều lần

- **WHEN** khách mua cùng một phiên bản ba lần trong năm với giá khác nhau
- **THEN** món đó chỉ chiếm một hạng, theo lần mua có giá cao nhất

#### Scenario: Có ít hơn năm món

- **WHEN** khách chỉ mua ba sản phẩm trong năm
- **THEN** trang xếp ba món đó và không chừa hạng trống

### Requirement: Tiền từng tháng và chuyện linh thú kể

Trang MUST vẽ số tiền của mười hai tháng trên cùng một thang đo, chạm hoặc chọn bằng bàn phím thì thấy số tiền của tháng, và có bảng số đi kèm. Bốn linh thú MUST kể: món mua nhiều nhất, nhóm hàng chiếm nhiều tiền nhất, ngày có đơn lớn nhất, số điểm đang có. Câu nào không có dữ liệu thì MUST NOT hiện.

#### Scenario: Xem số tiền một tháng

- **WHEN** khách chạm vào cánh diều của tháng 11
- **THEN** trang hiện "Tháng 11" và số tiền của tháng đó

#### Scenario: Chưa có điểm

- **WHEN** khách chưa có điểm, hoặc đang chọn nước không có điểm thành viên
- **THEN** câu của linh thú Heo không hiện, ba câu còn lại vẫn đủ

### Requirement: Khách chưa mua món nào

Khách chưa có đơn hoàn thành nào MUST thấy một câu nói rõ điều đó kèm đường tới trang sản phẩm. Trang MUST NOT hiện biểu đồ trống, hạng trống hay số 0.

#### Scenario: Tài khoản mới

- **WHEN** khách vừa lập tài khoản, chưa mua gì, mở rèm
- **THEN** khách thấy lời nhắn và nút xem sản phẩm, rồi tới lời cảm ơn

#### Scenario: Năm nay chưa mua, năm trước có mua

- **WHEN** khách chỉ có đơn hoàn thành trong năm 2025
- **THEN** trang mở sẵn ở năm 2025

### Requirement: Lời cảm ơn viết tay

Cuối trang, lời cảm ơn MUST hiện dần từng nét như đang được viết tay. Khách MUST cho hiện hết chữ ngay được và viết lại được. Lời cảm ơn MUST có bản chữ thường cho trình đọc màn hình và cho khách đang xem bằng ngôn ngữ khác.

#### Scenario: Chữ hiện từng nét

- **WHEN** khách cuộn tới lời cảm ơn
- **THEN** từng chữ hiện dần theo nét bút, đủ dấu tiếng Việt

#### Scenario: Đang xem bằng ngôn ngữ khác

- **WHEN** khách đang chọn tiếng Anh
- **THEN** dưới nét chữ tiếng Việt có bản dịch bằng chữ thường
