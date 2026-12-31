## Purpose

Quy định ba món quà giảm 50% ở trang "Recap 2026": ai được nhận, món nào được bốc, giá tính ra sao, dùng mấy lần, tới khi nào, và chủ kiểm soát chi phí thế nào.

## ADDED Requirements

### Requirement: Khi nào có quà

Phần quà MUST chỉ hiện khi đang trong mùa, trang web đang nhận đơn, và khách đang chọn nước có bật mô-đun quà (hiện chỉ Việt Nam). Hộp chưa mở MUST cần thêm công tắc "Quà năm mới giảm 50%" đang bật. Công tắc MUST mặc định tắt và chỉ chủ đổi được.

#### Scenario: Chưa bật công tắc

- **Trước đó** khách đủ điều kiện nhận quà nhưng chưa mở hộp nào
- **WHEN** khách mở trang khi công tắc quà đang tắt
- **THEN** trang đi thẳng từ phần tổng kết tới lời cảm ơn, không nhắc tới quà

#### Scenario: Trang web tạm ngừng nhận đơn

- **WHEN** chủ tắt "Nhận đơn trên trang web"
- **THEN** phần quà không hiện, kể cả khi công tắc quà đang bật

#### Scenario: Khách đang chọn Lào

- **WHEN** khách đang chọn Lào mở trang
- **THEN** khách không thấy hộp quà

### Requirement: Ai được mở quà

Chỉ khách đã đăng nhập và có ít nhất một đơn hoàn thành trước ngày 01/01/2027 MUST được mở quà. Máy chủ MUST kiểm tra lại điều này ở mỗi lần mở.

#### Scenario: Khách từng mua hàng

- **WHEN** khách có một đơn hoàn thành ngày 20/12/2026 mở trang
- **THEN** khách thấy ba hộp quà

#### Scenario: Tài khoản mới lập

- **WHEN** tài khoản chưa có đơn hoàn thành nào gửi thẳng yêu cầu mở hộp
- **THEN** máy chủ từ chối và không ghi gì

### Requirement: Mỗi hộp mở một lần

Mỗi khách MUST có đúng ba hộp cho cả mùa. Máy chủ MUST bốc ngẫu nhiên món trong hộp lúc khách mở và giữ lại kết quả. Khách MUST NOT đổi được món đã bốc, và ba hộp MUST là ba sản phẩm khác nhau.

#### Scenario: Mở một hộp

- **WHEN** khách bấm vào một hộp chưa mở
- **THEN** hộp mở ra thẻ của một sản phẩm kèm giá cũ, giá quà và ngày hết hạn

#### Scenario: Quay lại xem

- **Trước đó** khách đã mở hai hộp trên điện thoại
- **WHEN** khách mở trang trên máy tính
- **THEN** hai hộp đó đã mở sẵn với đúng hai món cũ, hộp thứ ba vẫn đóng

#### Scenario: Bấm hai lần liền

- **WHEN** hai yêu cầu mở cùng một hộp tới máy chủ gần như cùng lúc
- **THEN** chỉ một món được ghi và cả hai yêu cầu nhận về món đó

### Requirement: Món nào được bốc

Món được bốc MUST đang bán trên trang web, có giá gốc trong khoảng đặt ở Cài đặt (mặc định 50.000 ₫ đến 500.000 ₫), và còn hàng ở một cửa hàng giao được tới nơi khách đang chọn.

#### Scenario: Hàng ngoài khoảng giá

- **WHEN** khách mở ba hộp
- **THEN** không hộp nào ra món có giá gốc trên 500.000 ₫ hoặc dưới 50.000 ₫

#### Scenario: Không còn món phù hợp

- **WHEN** không còn món nào thỏa điều kiện ở nơi giao của khách
- **THEN** hộp vẫn đóng, khách được báo chọn nơi giao khác hoặc quay lại sau, và lượt mở không bị mất

### Requirement: Giá quà đúng một nửa

Giá quà MUST bằng một nửa giá bán hiện tại của món đó, giá lẻ thì làm tròn lên một đồng, nên MUST NOT giảm quá 50%. Giá này MUST chỉ áp dụng cho một chiếc của mỗi món quà. Máy chủ MUST tính lại giá lúc đặt hàng.

#### Scenario: Một chiếc

- **WHEN** khách bỏ vào giỏ một món quà giá gốc 119.000 ₫
- **THEN** giỏ ghi 59.500 ₫ cho món đó và tổng tiền tính theo giá này

#### Scenario: Ba chiếc

- **WHEN** khách tăng món quà giá gốc 119.000 ₫ lên ba chiếc
- **THEN** một chiếc tính 59.500 ₫, hai chiếc còn lại tính 119.000 ₫ mỗi chiếc, tổng 297.500 ₫, và giỏ nói rõ điều đó

#### Scenario: Giá đổi trong lúc khách xem giỏ

- **WHEN** giá món quà đổi sau khi khách mở giỏ, rồi khách bấm đặt hàng
- **THEN** không tạo đơn, trang hiện tổng mới để khách xem lại

#### Scenario: Gửi giá tự sửa

- **WHEN** một yêu cầu đặt hàng khai tổng tiền theo giá quà cho món không phải quà của khách
- **THEN** máy chủ không tạo đơn

### Requirement: Mỗi món quà dùng cho một đơn

Đặt hàng MUST ghi món quà vào đơn trong cùng một giao dịch cơ sở dữ liệu. Món quà đang nằm trong một đơn MUST NOT được tính giá quà ở đơn khác. Khi đơn đó bị hủy, giao không thành hoặc hết hạn trả tiền thì món quà MUST dùng lại được, nếu còn trong mùa.

#### Scenario: Đặt đơn thứ hai

- **WHEN** khách đã dùng món quà ở một đơn rồi mua lại món đó
- **THEN** đơn sau tính giá thường

#### Scenario: Đơn bị hủy

- **WHEN** đơn có món quà bị hủy ngày 10/01/2027
- **THEN** khách đặt lại món đó vẫn được giá quà

#### Scenario: Đặt từ hai máy cùng lúc

- **WHEN** khách bấm đặt hàng cùng một món quà trên hai máy gần như cùng lúc
- **THEN** chỉ một đơn được giá quà

#### Scenario: Khách trả lại món quà

- **WHEN** khách trả món quà sau khi đã nhận
- **THEN** khách được hoàn đúng số tiền đã trả cho món đó và món quà không dùng lại được

### Requirement: Đơn có quà ghi đúng số tiền đã trả

Dòng hàng của món quà MUST lưu giá quà làm đơn giá và tên hàng có ghi là quà năm mới. Hoàn tiền, hóa đơn điện tử, điểm tích được và báo cáo doanh thu MUST tính theo số tiền khách thực trả.

#### Scenario: Trả riêng món quà trong đơn lớn

- **Trước đó** một đơn gồm món quà 250.000 ₫ (giá gốc 500.000 ₫) và một món 5.000.000 ₫
- **WHEN** khách chỉ trả món quà
- **THEN** khách được hoàn 250.000 ₫

#### Scenario: Cửa hàng xem đơn

- **WHEN** cửa hàng mở đơn có một chiếc giá quà và hai chiếc giá thường của cùng một món
- **THEN** đơn có hai dòng riêng, dòng giá quà ghi rõ là quà năm mới

### Requirement: Thẻ sản phẩm phủ sắc Tết

Thẻ của món quà chưa dùng MUST phủ hoa mai, hoa đào, có dấu 50%, giá quà và giá cũ, ở trang Recap, trang chủ và trang cửa hàng của chính khách đó. Khách khác MUST thấy thẻ thường. Khi món quà đã dùng hoặc hết hạn, thẻ ở trang chủ và trang cửa hàng MUST trở lại bình thường.

#### Scenario: Thêm vào giỏ từ thẻ quà

- **WHEN** khách bấm "Thêm vào giỏ" trên thẻ quà
- **THEN** một chiếc của đúng phiên bản đã bốc vào giỏ với giá quà

#### Scenario: Món quà đã dùng

- **WHEN** khách đã đặt món quà rồi mở lại trang Recap
- **THEN** hộp đó vẫn mở, thẻ ghi đã dùng ở đơn nào và không còn nút thêm vào giỏ

#### Scenario: Món quà vừa hết hàng

- **WHEN** món quà không còn hàng ở nơi khách chọn
- **THEN** thẻ ghi tạm hết hàng, nút thêm vào giỏ bị khóa, và quà vẫn giữ tới hết hạn

#### Scenario: Mở trang sản phẩm

- **WHEN** khách mở trang của sản phẩm có phiên bản là món quà chưa dùng
- **THEN** cạnh giá thường có dòng cho biết một chiếc của phiên bản đó được tính giá quà

### Requirement: Quà hết hạn cuối mùa

Giá quà MUST dùng được đến hết ngày 05/02/2027 theo giờ Việt Nam. Sau đó giỏ hàng và đặt hàng MUST tính giá thường.

#### Scenario: Giỏ để qua ngày hết hạn

- **Trước đó** ngày 05/02/2027 khách để món quà trong giỏ
- **WHEN** khách mở lại giỏ ngày 06/02/2027
- **THEN** món đó tính giá thường và giỏ báo quà đã hết hạn

### Requirement: Chủ kiểm soát chi phí

Trang Cài đặt MUST cho chủ thấy số hộp đã mở, số quà đã dùng và tổng số tiền đã giảm. Tắt công tắc MUST ngừng mở thêm hộp, còn món đã bốc MUST vẫn dùng được tới hết hạn đã ghi trên thẻ.

#### Scenario: Tắt giữa chừng

- **Trước đó** khách đã mở một hộp
- **WHEN** chủ tắt công tắc quà
- **THEN** khách vẫn thấy và dùng được món đó, hai hộp chưa mở không còn hiện

#### Scenario: Người không phải chủ

- **WHEN** quản lý cửa hàng mở thẳng trang Cài đặt
- **THEN** người đó bị từ chối như hiện nay
