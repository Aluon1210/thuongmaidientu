# Khách hàng thân thiết

## Purpose

Lưu khách hàng thân thiết dùng chung mọi chuỗi, nhận diện bằng số điện thoại, liên kết với tài khoản trang web và sổ điểm tích, đổi điểm.

## Requirements

### Requirement: Khách nhận diện bằng số điện thoại không trùng

Khách hàng MUST dùng chung toàn doanh nghiệp và được nhận diện bằng số điện thoại. Cơ sở dữ liệu MUST từ chối hai khách cùng số điện thoại.

#### Scenario: Trùng số điện thoại

- **Trước đó** đã có khách số "0901234567"
- **WHEN** lưu thêm một khách số "0901234567"
- **THEN** cơ sở dữ liệu từ chối bản ghi thứ hai

### Requirement: Liên kết tài khoản trang web

Khách hàng MUST có thể liên kết với tối đa một tài khoản trang web, và một tài khoản chỉ liên kết với tối đa một khách. Khi tài khoản trang web bị xóa, khách hàng và lịch sử mua MUST còn nguyên, chỉ mất liên kết.

#### Scenario: Khách xóa tài khoản trang web

- **Trước đó** khách đã liên kết tài khoản trang web và có đơn hàng
- **WHEN** khách tự xóa tài khoản trang web
- **THEN** khách hàng và các đơn vẫn còn, liên kết tài khoản để trống

### Requirement: Sổ điểm ghi mọi lần điểm thay đổi

Mỗi lần điểm của khách thay đổi MUST có một dòng sổ điểm gồm số điểm cộng hoặc trừ, đơn liên quan nếu có, lý do và người thực hiện. Số điểm hiện có MUST bằng tổng sổ điểm; hệ thống MUST NOT lưu số dư điểm ở chỗ khác.

#### Scenario: Tích, đổi rồi trả hàng

- **Trước đó** khách được cộng 50 điểm từ một đơn và dùng 20 điểm ở đơn sau
- **WHEN** khách trả lại hàng của đơn đầu, bị trừ 10 điểm
- **THEN** sổ điểm có ba dòng +50, -20, -10 và số điểm hiện có là 20

### Requirement: Hạng thành viên tính từ đơn hàng

Hạng thành viên MUST được tính từ tổng các đơn hoàn thành (đã trừ đơn trả) của khách trong 12 tháng gần nhất, so với mốc hạng trong Cài đặt. Hệ thống MUST NOT lưu hạng thành viên thành một cột riêng.

#### Scenario: Khách rớt hạng khi chi tiêu cũ quá 12 tháng

- **Trước đó** mốc hạng Vàng là 20 triệu và khách chỉ có đơn 25 triệu cách đây 13 tháng
- **WHEN** xem hạng của khách
- **THEN** khách không còn hạng Vàng

### Requirement: Không xóa khách đã có đơn hoặc điểm

Cơ sở dữ liệu MUST chặn xóa khách hàng đã có đơn hoặc dòng sổ điểm.

#### Scenario: Xóa khách đã mua hàng

- **Trước đó** khách đã có một đơn
- **WHEN** xóa khách đó
- **THEN** cơ sở dữ liệu từ chối việc xóa

### Requirement: Màn hình khách hàng

Người có quyền xem khách hàng MUST tìm được khách theo số điện thoại và xem thông tin, điểm, lịch sử mua, bảo hành trong phạm vi của mình. Từ khóa MUST NOT lên địa chỉ trang. Trang MUST NOT hiện giá vốn, MUST NOT cho tạo khách hay xóa hàng loạt.

#### Scenario: Khách ngoài phạm vi

- **WHEN** quản lý mở thẳng trang xem hoặc sửa khách không có đơn trong phạm vi
- **THEN** trang báo không tìm thấy

#### Scenario: Đơn nơi khác

- **WHEN** khách có đơn hoàn thành ở cửa hàng ngoài phạm vi và người xem có quyền tra cứu hóa đơn
- **THEN** đơn đó hiện món và bảo hành, tiền và trạng thái là dấu gạch

#### Scenario: Xóa khách đã có đơn

- **WHEN** chủ xóa một khách đã có đơn
- **THEN** khách còn nguyên và hiện lý do

### Requirement: Tích điểm khi đơn hoàn thành

Khi đơn quầy hoặc đơn trực tuyến có gắn khách hoàn thành, hệ thống MUST cộng cho khách số điểm bằng tổng tiền đơn chia mức tích điểm trong Cài đặt, bỏ phần lẻ, trong cùng giao dịch hoàn thành đơn. Mỗi đơn MUST chỉ được tích điểm một lần và cơ sở dữ liệu MUST từ chối dòng tích điểm thứ hai của cùng đơn. Đơn không có khách, đơn trả hàng hoặc đơn chưa đủ một điểm MUST NOT ghi sổ điểm. Dòng do hệ thống tự cộng để trống người thực hiện.

#### Scenario: Đơn 105.000đ

- **Trước đó** mức tích điểm là 10.000đ được 1 điểm
- **WHEN** đơn 105.000đ của một khách hoàn thành ở quầy hoặc trên trang web
- **THEN** sổ điểm của khách thêm một dòng 10 điểm

#### Scenario: Hoàn thành hai lần

- **WHEN** đơn đã tích điểm được xử lý hoàn thành lần nữa
- **THEN** số điểm của khách không đổi

#### Scenario: Hoàn thành đơn bị lỗi

- **WHEN** giao dịch hoàn thành đơn bị hủy giữa chừng
- **THEN** đơn chưa hoàn thành và khách không được cộng điểm

#### Scenario: Cộng bù đơn cũ

- **WHEN** chạy lệnh cộng bù hai lần liên tiếp
- **THEN** đơn cũ đã hoàn thành được cộng điểm ở lần đầu, lần sau không cộng thêm

### Requirement: Đổi điểm thành tiền tại quầy

Điểm MUST chỉ đổi được cho đơn tại quầy của chính khách đó, trong giao dịch bán, theo giá trị một điểm trong Cài đặt. Số điểm đổi MUST NOT vượt số điểm đang có, và số tiền trừ MUST NOT vượt số phải trả sau giảm giá. Mỗi đơn MUST chỉ đổi điểm một lần. Phần tiền lẻ dưới giá trị một điểm MUST NOT làm khách mất thêm điểm. Khi giá trị một điểm bằng 0 thì không đổi được điểm.

#### Scenario: Đổi 50 điểm

- **Trước đó** khách có 60 điểm, 1 điểm bằng 100đ
- **WHEN** khách dùng 50 điểm cho đơn 200.000đ tại quầy
- **THEN** đơn được trừ 5.000đ và khách còn 10 điểm

#### Scenario: Hai máy cùng đổi

- **Trước đó** khách có 60 điểm
- **WHEN** hai máy cùng lúc đổi 50 điểm cho hai đơn của khách
- **THEN** một máy đổi được, máy kia bị từ chối và không ghi gì

#### Scenario: Số phải trả nhỏ hơn giá trị điểm

- **WHEN** đơn còn phải trả 3.050đ và 1 điểm bằng 100đ
- **THEN** khách dùng được tối đa 30 điểm, 50đ còn lại trả bằng tiền

### Requirement: Thu hồi điểm khi hủy đơn đã thu tiền

Khi đơn đã thu tiền bị hủy, hệ thống MUST trừ số điểm đã tích và trả lại số điểm đã đổi của chính đơn đó, theo số đã ghi trong sổ điểm, trong cùng giao dịch hủy. Mỗi đơn MUST chỉ được thu hồi một lần. Số điểm của khách được phép âm; khi âm, nơi hiện điểm MUST nêu lý do và khách MUST NOT đổi điểm được.

#### Scenario: Hủy đơn sau khi chủ đổi mức điểm

- **Trước đó** khách có 7 điểm, mua đơn được cộng 50 điểm và dùng 20 điểm
- **WHEN** chủ đổi mức tích điểm rồi đơn bị hủy
- **THEN** khách còn đúng 7 điểm

#### Scenario: Khách đã tiêu điểm vừa tích

- **Trước đó** khách được cộng 50 điểm từ một đơn và đã dùng hết
- **WHEN** đơn đó bị hủy
- **THEN** khách có -50 điểm, thấy lý do, và bị từ chối khi đổi điểm

#### Scenario: Thu hồi bị lỗi

- **WHEN** thu hồi điểm báo lỗi giữa chừng
- **THEN** đơn vẫn ở trạng thái hoàn thành và điểm không đổi
