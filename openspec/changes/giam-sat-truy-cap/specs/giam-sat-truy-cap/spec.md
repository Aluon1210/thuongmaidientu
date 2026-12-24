## Purpose

Giúp chủ doanh nghiệp phát hiện bất thường và kiểm soát truy cập trên toàn hệ thống.

## ADDED Requirements

### Requirement: Quyền giám sát

Hệ thống MUST chỉ cho chủ doanh nghiệp xem số liệu và thay đổi lệnh chặn.

#### Scenario: Gọi trực tiếp
- **WHEN** nhân viên có quyền xem doanh thu mở thẳng trang hoặc gọi thao tác của `Livewire`
- **THEN** hệ thống từ chối, không trả số liệu và không thay đổi lệnh chặn

### Requirement: Theo dõi lưu lượng

Hệ thống MUST thống kê từng yêu cầu theo thời điểm, phương thức, mẫu đường dẫn, mã phản hồi, thời gian xử lý và IP mà không lưu dữ liệu biểu mẫu hay tham số truy vấn.

#### Scenario: Tìm đường dẫn lỗi
- **WHEN** chủ lọc một giờ qua và chọn nhóm lỗi `5xx`
- **THEN** biểu đồ, bảng đường dẫn và danh sách IP cùng phản ánh bộ lọc
- **Và** các yêu cầu cùng phương thức và mẫu đường dẫn được gộp dù mã bản ghi khác nhau

#### Scenario: Chưa có dữ liệu
- **WHEN** khoảng đã chọn không có yêu cầu
- **THEN** trang báo chưa có dữ liệu và cho phép đặt lại bộ lọc

### Requirement: Chặn tạm thời và phục hồi

Hệ thống MUST kiểm tra IP, lý do, thời hạn và quyền khi xác nhận, ghi người thao tác và cho phép gỡ sớm.

#### Scenario: Chặn một địa chỉ
- **WHEN** chủ xác nhận chặn một IP hợp lệ trong một giờ
- **THEN** yêu cầu tiếp theo từ IP đó đến trang bán hàng hoặc quản trị nhận `403` và được ghi là bị chặn
- **Và** IP khác vẫn chịu các quy tắc truy cập bình thường

#### Scenario: Từ chối thao tác không hợp lệ
- **WHEN** chủ nhập IP sai, IP đang dùng, địa chỉ được bảo vệ, thời hạn ngoài lựa chọn hoặc thiếu lý do
- **THEN** biểu mẫu báo lỗi tại trường liên quan và không tạo lệnh

#### Scenario: Hết hạn hoặc gỡ sớm
- **WHEN** tới thời điểm hết hạn hoặc chủ xác nhận gỡ lệnh
- **THEN** yêu cầu kế tiếp được xử lý theo quyền thông thường và lịch sử vẫn thể hiện cách kết thúc lệnh
