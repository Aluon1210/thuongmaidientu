# Đặc tả thay đổi

## Purpose

Lưu đơn bán tại quầy và trực tuyến, đơn trả hàng, các lần thanh toán, ca làm và chốt két, thông tin giao hàng của cửa hàng và việc duyệt bằng mã PIN.

## ADDED Requirements

### Requirement: Đơn bán thuộc một kênh và một cửa hàng xử lý

Mỗi đơn MUST có kênh (tại quầy hoặc trực tuyến), cửa hàng xử lý, người lập đơn, người bán (tư vấn) và khách hàng nếu có. Trạng thái MUST là một trong: chờ xác nhận, đang giao, hoàn thành, giao không thành, đã hủy. Đơn MUST lưu thời điểm hoàn thành để báo cáo theo ngày.

#### Scenario: Bán tại quầy

- **WHEN** thu ngân A01 bán một đơn và chọn Lan là người bán
- **THEN** đơn có kênh tại quầy, cửa hàng A01, người lập là thu ngân, người bán là Lan, trạng thái hoàn thành và thời điểm hoàn thành

#### Scenario: Đơn trực tuyến chờ cửa hàng xác nhận

- **WHEN** khách đặt hàng trên trang web và hệ thống gán cho cửa hàng gần nhất là A02
- **THEN** đơn có kênh trực tuyến, cửa hàng A02, trạng thái chờ xác nhận, chưa có thời điểm hoàn thành

### Requirement: Dòng đơn lưu tên, giá bán và giá vốn lúc bán

Mỗi dòng đơn MUST lưu biến thể, tên hiển thị lúc bán, số lượng, đơn giá bán, giá vốn bình quân lúc bán và thành tiền, để hóa đơn cũ và lãi gộp không đổi khi sản phẩm hoặc giá vốn đổi sau này.

#### Scenario: Đổi giá sau khi bán

- **Trước đó** một đơn đã bán biến thể với giá 150.000đ, giá vốn 100.000đ
- **WHEN** văn phòng đổi giá biến thể thành 170.000đ
- **THEN** dòng đơn cũ vẫn ghi giá 150.000đ và giá vốn 100.000đ

### Requirement: Dòng đơn lưu thuế suất lúc bán

Mỗi dòng đơn MUST lưu mã thuế suất GTGT của sản phẩm tại lúc bán, để hóa đơn điện tử xuất sau đó vẫn đúng thuế suất của ngày bán.

#### Scenario: Thuế suất đổi sau khi bán

- **Trước đó** một đơn đã bán sản phẩm khi thuế suất là `8`
- **WHEN** kế toán đổi thuế suất sản phẩm thành `10` rồi khách yêu cầu xuất hóa đơn cho đơn cũ
- **THEN** dòng đơn vẫn ghi thuế suất `8`

### Requirement: Dòng đơn lưu hạn bảo hành lúc bán

Khi đơn hoàn thành, mỗi dòng có sản phẩm được bảo hành MUST lưu ngày hết bảo hành bằng ngày hoàn thành cộng thời hạn bảo hành của sản phẩm lúc đó. Đổi thời hạn bảo hành của sản phẩm sau này MUST NOT đổi hạn của hàng đã bán.

#### Scenario: Bán tại quầy hàng bảo hành 12 tháng

- **WHEN** A01 bán "Tai nghe X" bảo hành 12 tháng, đơn hoàn thành ngày 22/12/2026
- **THEN** dòng đơn lưu hạn bảo hành đến ngày 22/12/2027

#### Scenario: Đơn trực tuyến tính từ ngày giao xong

- **WHEN** đơn trực tuyến có "Tai nghe X" giao xong ngày 25/12/2026
- **THEN** dòng đơn lưu hạn bảo hành đến ngày 25/12/2027

#### Scenario: Đổi chính sách bảo hành

- **Trước đó** dòng đơn đã lưu hạn bảo hành đến 22/12/2027
- **WHEN** văn phòng đổi thời hạn bảo hành của sản phẩm thành 6 tháng
- **THEN** dòng đơn cũ vẫn có hạn đến 22/12/2027

### Requirement: Ghi số sê-ri hoặc IMEI lúc bán

Dòng đơn MUST có thể lưu số sê-ri hoặc IMEI của món hàng. Dòng có sê-ri MUST có số lượng 1; bán hai máy thì ghi hai dòng. Hệ thống MUST NOT theo dõi sê-ri trong kho trước lúc bán.

#### Scenario: Bán hai máy cùng loại

- **WHEN** thu ngân bán 2 "Tai nghe X" và quét hai số sê-ri
- **THEN** đơn có hai dòng, mỗi dòng số lượng 1 và một số sê-ri

### Requirement: Đơn có hàng bảo hành phải gắn khách

Đơn có ít nhất một dòng sản phẩm được bảo hành MUST gắn với một khách hàng (số điện thoại) trước khi hoàn thành, để sau này tra cứu được dù khách mất hóa đơn.

#### Scenario: Thiếu số điện thoại

- **WHEN** thu ngân hoàn thành đơn có "Tai nghe X" mà chưa nhập số điện thoại khách
- **THEN** hệ thống không cho hoàn thành và yêu cầu nhập số điện thoại

#### Scenario: Đơn không có hàng bảo hành

- **WHEN** thu ngân hoàn thành đơn chỉ có hàng không bảo hành và không nhập số điện thoại
- **THEN** đơn hoàn thành bình thường

### Requirement: Tra cứu đơn ở mọi cửa hàng

Người có quyền "Tra cứu hóa đơn" MUST tìm được đơn của mọi cửa hàng theo số điện thoại khách, mã hóa đơn in trên hóa đơn giấy hoặc số sê-ri. Kết quả MUST cho thấy ngày mua, cửa hàng, từng món, số đã trả lại và tình trạng bảo hành của từng món. Người không có quyền MUST bị từ chối.

#### Scenario: Tra theo số điện thoại

- **Trước đó** khách "0901234567" có ba đơn ở A01 và B01
- **WHEN** nhân viên A02 có quyền tra cứu gõ "0901234567"
- **THEN** hiện ba đơn, mới nhất trước, mỗi món ghi "Còn bảo hành đến …" hoặc "Hết hạn"

#### Scenario: Tra theo mã hóa đơn

- **WHEN** nhân viên quét mã vạch hoặc gõ mã "DH000456" in trên hóa đơn giấy
- **THEN** hiện đúng đơn số 456 kèm các đơn trả hàng của nó

#### Scenario: Tra theo sê-ri khi khách mất hóa đơn

- **WHEN** nhân viên gõ số sê-ri của máy khách mang tới
- **THEN** hiện đơn và dòng đơn đã bán máy đó

#### Scenario: Không có quyền tra cứu

- **WHEN** người dùng không có quyền "Tra cứu hóa đơn" mở trang tra cứu
- **THEN** hệ thống từ chối truy cập

### Requirement: Trả hàng là đơn âm trỏ về đơn gốc

Đơn trả hàng MUST là một đơn có số lượng và số tiền âm, trỏ về đơn gốc; mỗi dòng trả trỏ về dòng đã bán. Cộng các đơn hoàn thành trong một khoảng thời gian MUST cho ra doanh thu và số lượng đã trừ hàng trả.

#### Scenario: Khách trả một trong hai món

- **Trước đó** đơn gốc bán 2 cái, mỗi cái 150.000đ, hoàn thành trong tháng 1
- **WHEN** khách trả 1 cái trong tháng 2
- **THEN** có đơn trả trỏ về đơn gốc với dòng -1 cái và tổng -150.000đ, hoàn thành trong tháng 2
- **Và** doanh thu tháng 2 của cửa hàng bị trừ 150.000đ

### Requirement: Giảm giá và đổi điểm trên đơn

Đơn MUST lưu số tiền giảm giá trên cả đơn và số tiền trừ bằng điểm. Khi giảm giá vượt ngưỡng, đơn MUST lưu người đã duyệt bằng mã PIN.

#### Scenario: Giảm giá vượt ngưỡng

- **Trước đó** ngưỡng giảm giá trong Cài đặt là 10%
- **WHEN** thu ngân giảm 15% và quản lý nhập mã PIN trên máy
- **THEN** đơn lưu số tiền giảm và người duyệt là quản lý đó

### Requirement: Hủy đơn đã thu tiền có người duyệt

Khi hủy một đơn đã thu tiền, đơn MUST lưu người hủy, người duyệt, lý do và thời điểm hủy.

#### Scenario: Hủy đơn đã thu tiền

- **WHEN** thu ngân hủy một đơn đã thu tiền với lý do "khách đổi ý" và quản lý duyệt bằng mã PIN
- **THEN** đơn ở trạng thái đã hủy, lưu người hủy, người duyệt, lý do và thời điểm hủy

### Requirement: Một đơn có thể có nhiều lần thanh toán

Mỗi lần thanh toán MUST lưu đơn, phương thức (tiền mặt, chuyển khoản/QR, thẻ, ví điện tử, thu hộ), số tiền, trạng thái (chờ, đã nhận, thất bại), người nhận tiền, ca nhận tiền và thời điểm nhận. Hoàn tiền MUST lưu là số tiền âm.

#### Scenario: Trả một phần tiền mặt, một phần QR

- **WHEN** khách trả đơn 500.000đ gồm 200.000đ tiền mặt và 300.000đ quét QR
- **THEN** đơn có hai lần thanh toán, mỗi lần đúng phương thức và số tiền

#### Scenario: Hoàn tiền khi trả hàng

- **WHEN** đơn trả hàng hoàn 150.000đ tiền mặt
- **THEN** có một lần thanh toán -150.000đ thuộc đơn trả, tính vào ca đang mở

### Requirement: Mã giao dịch thanh toán không trùng

Lần thanh toán qua QR hoặc cổng thanh toán MUST lưu mã giao dịch của bên cung cấp. Cơ sở dữ liệu MUST từ chối hai lần thanh toán cùng mã giao dịch, để báo nhận tiền gửi lặp lại không ghi tiền hai lần.

#### Scenario: Ngân hàng gửi lại cùng một báo nhận tiền

- **Trước đó** đã có lần thanh toán với mã giao dịch "FT2612220001"
- **WHEN** lưu thêm một lần thanh toán với mã "FT2612220001"
- **THEN** cơ sở dữ liệu từ chối bản ghi thứ hai

### Requirement: Đơn trực tuyến lưu thông tin giao hàng

Đơn trực tuyến MUST lưu tên, số điện thoại, địa chỉ và tọa độ người nhận, nhân viên giao, thời điểm bắt đầu giao và thời điểm giao xong.

#### Scenario: Nhân viên cửa hàng giao đơn

- **WHEN** A02 xác nhận đơn trực tuyến và giao cho nhân viên Minh đi giao
- **THEN** đơn ở trạng thái đang giao, lưu Minh là nhân viên giao và thời điểm bắt đầu giao

### Requirement: Ca làm và chốt két

Mỗi ca MUST thuộc một người và một cửa hàng, lưu tiền đầu ca, thời điểm mở, thời điểm đóng, tiền mặt dự kiến lúc đóng, tiền mặt đếm được, người xác nhận và thời điểm xác nhận. Tiền thu hộ MUST tính vào ca của người mang tiền về.

#### Scenario: Chốt ca lệch tiền

- **Trước đó** ca mở với 1.000.000đ, trong ca thu 3.000.000đ tiền mặt
- **WHEN** thu ngân đóng ca và đếm được 3.950.000đ
- **THEN** ca lưu dự kiến 4.000.000đ, đếm được 3.950.000đ, và chờ quản lý xác nhận

#### Scenario: Tiền thu hộ vào ca người giao

- **WHEN** nhân viên giao mang về 500.000đ tiền thu hộ của một đơn trực tuyến
- **THEN** lần thanh toán thu hộ đó thuộc ca đang mở của nhân viên giao

### Requirement: Mã PIN duyệt được lưu an toàn

Người dùng MUST có thể có một mã PIN dùng để duyệt trên máy bán hàng. Mã PIN MUST lưu dưới dạng đã băm, không lưu dạng đọc được.

#### Scenario: Đặt mã PIN

- **WHEN** quản lý đặt mã PIN "4826"
- **THEN** cơ sở dữ liệu chỉ lưu chuỗi đã băm, không chứa "4826"

### Requirement: Không xóa người hoặc cửa hàng đã có chứng từ bán hàng

Cơ sở dữ liệu MUST chặn xóa người dùng đã lập đơn, bán hàng, nhận tiền, mở ca, giao hàng hoặc duyệt; và chặn xóa cửa hàng đã có đơn hoặc ca.

#### Scenario: Xóa nhân viên đã bán hàng

- **Trước đó** nhân viên là người bán của một đơn
- **WHEN** xóa tài khoản nhân viên đó
- **THEN** cơ sở dữ liệu từ chối việc xóa
