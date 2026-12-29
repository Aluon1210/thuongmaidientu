# tiep-nhan-bao-hanh Specification

## Purpose

Theo dõi thiết bị khách gửi bảo hành từ tiếp nhận, phân công xử lý đến bàn giao lại; giữ đúng quyền cửa hàng và lịch sử, bảo vệ thông tin khách và tránh hoàn tiền trong khi còn giữ máy.

## Requirements

### Requirement: Tiếp nhận máy đủ điều kiện

Hệ thống MUST chỉ nhận dòng máy số lượng một thuộc đơn bán đã hoàn thành, có khách liên kết, chưa trả hàng và còn hạn bảo hành. Người nhận MUST có quyền tiếp nhận và tra cứu, chọn cửa hàng đang hoạt động trong phạm vi. Việc tìm đơn MUST bằng mã đơn, số điện thoại hoặc sê-ri chính xác.

#### Scenario: Nhận khác cửa hàng bán

- **WHEN** nhân viên tìm đúng chứng từ và nhận máy hợp lệ tại cửa hàng mình có quyền
- **THEN** phiếu liên kết dòng bán gốc và khách, lưu cửa hàng nhận cùng tình trạng, liên hệ, phụ kiện và thời điểm nhận

#### Scenario: Máy không đủ điều kiện

- **WHEN** máy đã trả hàng, hết hạn, đơn chưa hoàn thành hoặc sê-ri nhập khác chứng từ
- **THEN** hệ thống báo lý do và không tạo phiếu

### Requirement: Một phiếu đang mở cho mỗi máy

Mỗi dòng máy MUST chỉ có một phiếu chưa bàn giao lại. Kiểm tra MUST có hiệu lực khi thao tác đồng thời với nhận bảo hành hoặc trả hàng.

#### Scenario: Hai nhân viên cùng nhận một máy

- **WHEN** hai yêu cầu tiếp nhận cùng dòng máy được gửi đồng thời
- **THEN** chỉ một phiếu được tạo, yêu cầu còn lại nhận thông báo máy đang được giữ

#### Scenario: Nhận lại sau lần trước

- **WHEN** phiếu trước đã trả máy và dòng máy vẫn đủ điều kiện
- **THEN** có thể tiếp nhận lần mới và giữ lịch sử lần trước

### Requirement: Trạng thái xử lý và bàn giao

Phiếu MUST đi theo thứ tự tiếp nhận, đang xử lý, chờ trả, đã trả. Bắt đầu xử lý MUST có kỹ thuật viên đang hoạt động và có quyền tại cửa hàng nhận. Chờ trả MUST có kết quả; bàn giao MUST ghi người nhận lại, nhân viên và thời điểm. Mỗi thay đổi MUST có nhật ký và MUST NOT quay ngược hoặc xóa phiếu.

#### Scenario: Hoàn tất vòng bảo hành

- **WHEN** nhân viên đủ quyền phân công, kỹ thuật viên xử lý rồi thu ngân bàn giao
- **THEN** phiếu lưu đủ người, kết quả và mốc thời gian theo thứ tự

#### Scenario: Gửi thao tác trên trạng thái cũ

- **WHEN** thao tác được gửi lặp hoặc bỏ qua một trạng thái
- **THEN** hệ thống từ chối và không ghi thêm lịch sử chuyển trạng thái

### Requirement: Quyền theo cửa hàng tiếp nhận

Danh sách và mở thẳng phiếu MUST kiểm tra quyền cùng phạm vi cửa hàng nhận. Thu ngân được nhận và trả máy; quản lý được phân công, xử lý trong phạm vi; kỹ thuật viên MUST chỉ xem và xử lý phiếu được giao cho mình, MUST NOT phân công cho người khác.

#### Scenario: Kỹ thuật viên mở phiếu chưa được giao

- **WHEN** kỹ thuật viên truy cập trực tiếp phiếu của đồng nghiệp hoặc cửa hàng khác
- **THEN** hệ thống từ chối và không tiết lộ nội dung

### Requirement: Bảo toàn tồn bán và tiền

Nhận, xử lý và bàn giao bảo hành MUST NOT thay đổi tồn hàng bán, thanh toán hoặc doanh thu. Hoàn tiền trả hàng MUST bị từ chối cho dòng máy đang có phiếu chưa bàn giao lại, kể cả gọi trực tiếp nghiệp vụ.

#### Scenario: Trả món khác trong cùng đơn

- **WHEN** khách trả món không nằm trong phiếu bảo hành đang mở
- **THEN** nghiệp vụ trả hàng xử lý theo điều kiện hiện có và không bị chặn bởi món đang bảo hành

### Requirement: Màn hình nhân viên và thông tin khách

Nhân viên MUST có danh sách lọc trạng thái, cửa hàng, người phụ trách và hẹn trả, cùng biểu mẫu nhận và chi tiết lịch sử. Khách MUST chỉ xem mã phiếu, trạng thái, cửa hàng, hẹn trả và kết quả của đơn thuộc mình; ghi chú nội bộ và tài khoản nhân viên MUST NOT xuất hiện.

#### Scenario: Tiếp nhận từ tra cứu

- **WHEN** thu ngân tìm thấy máy đủ điều kiện từ tra cứu hóa đơn
- **THEN** có đường dẫn tới biểu mẫu tiếp nhận, lỗi nhập được giữ tại ô và thành công chuyển tới chi tiết phiếu

#### Scenario: Khách xem đơn

- **WHEN** khách mở chi tiết đơn thuộc mình có bảo hành
- **THEN** thấy thông tin công khai tương ứng, không thấy phiếu khách khác hoặc thông tin nội bộ
