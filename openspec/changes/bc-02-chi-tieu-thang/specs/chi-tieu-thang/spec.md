# Spec Delta

## Purpose

Cho phép cấp trên đặt mục tiêu doanh số tháng cho cửa hàng, quản lý cửa hàng chia mục tiêu đó cho từng nhân viên, và cho mọi người xem được phần trăm đạt của mình so với doanh số thực tế.

## ADDED Requirements

### Requirement: Đặt chỉ tiêu cho cửa hàng
Hệ thống MUST cho người có quyền đặt được một chỉ tiêu doanh số mỗi tháng cho mỗi cửa hàng trong phạm vi đơn vị của người đó; đặt lại chỉ tiêu tháng đã có MUST ghi đè số cũ, không tạo thêm dòng.

#### Scenario: Đặt chỉ tiêu cho cửa hàng trong phạm vi
- **WHEN** người có quyền đặt chỉ tiêu tháng 800 triệu cho một cửa hàng thuộc phạm vi đơn vị của mình
- **THEN** hệ thống lưu chỉ tiêu đó cho đúng cửa hàng và đúng tháng

#### Scenario: Không đặt được cho cửa hàng ngoài phạm vi
- **WHEN** người dùng cố đặt chỉ tiêu cho một cửa hàng ngoài phạm vi đơn vị của mình, kể cả khi tự đổi mã đơn vị trên đường dẫn hoặc trong yêu cầu gửi lên
- **THEN** hệ thống từ chối và không lưu

### Requirement: Chia chỉ tiêu cho nhân viên
Quản lý cửa hàng MUST chia được chỉ tiêu tháng của cửa hàng mình cho từng nhân viên đang phân công tại cửa hàng đó; nếu tổng phần chia vượt chỉ tiêu của cửa hàng, hệ thống MUST cảnh báo nhưng vẫn cho lưu.

#### Scenario: Chia chỉ tiêu cho nhân viên trong cửa hàng
- **WHEN** quản lý chia 150 triệu cho một nhân viên đang làm tại cửa hàng mình quản lý
- **THEN** hệ thống lưu phần chỉ tiêu riêng của nhân viên đó tại cửa hàng này

#### Scenario: Tổng phần chia vượt chỉ tiêu cửa hàng vẫn lưu được
- **WHEN** tổng các phần chia cho nhân viên của một cửa hàng vượt quá chỉ tiêu đã đặt cho cửa hàng đó
- **THEN** hệ thống hiện cảnh báo và vẫn lưu phần chia vừa nhập

#### Scenario: Không chia được cho nhân viên ngoài phạm vi
- **WHEN** quản lý cố chia chỉ tiêu cho một nhân viên không thuộc phạm vi đơn vị đang phụ trách, kể cả khi tự đổi mã nhân viên trên đường dẫn hoặc trong yêu cầu gửi lên
- **THEN** hệ thống từ chối và không lưu

### Requirement: Phần trăm đạt của cửa hàng
Hệ thống MUST tính phần trăm đạt của một cửa hàng trong tháng bằng doanh thu đơn quầy đã hoàn thành của cửa hàng đó chia cho chỉ tiêu đã đặt cho cửa hàng, nhân 100.

#### Scenario: Tính phần trăm đạt bình thường
- **WHEN** cửa hàng có chỉ tiêu tháng 800 triệu và doanh thu đơn quầy tháng đó là 400 triệu
- **THEN** hệ thống hiện phần trăm đạt là 50%

#### Scenario: Chưa đặt chỉ tiêu thì không chia cho 0
- **WHEN** một cửa hàng chưa được đặt chỉ tiêu cho tháng đang xem
- **THEN** hệ thống hiện rõ là chưa đặt chỉ tiêu, không hiện phép chia cho 0 hay lỗi

#### Scenario: Chỉ tiêu bằng 0
- **WHEN** chỉ tiêu của cửa hàng cho tháng đó được đặt bằng 0
- **THEN** hệ thống hiện rõ chỉ tiêu bằng 0, không chia cho 0

### Requirement: Phần trăm đạt của nhân viên
Hệ thống MUST tính phần trăm đạt của một nhân viên trong tháng bằng tổng doanh số cá nhân của nhân viên đó trong tháng (cộng dồn mọi cửa hàng đã bán, theo cách tính đã có ở BC-01) chia cho tổng các phần chỉ tiêu đã chia cho nhân viên đó trong tháng ở mọi cửa hàng, nhân 100.

#### Scenario: Nhân viên làm một cửa hàng trong cả tháng
- **WHEN** nhân viên được chia chỉ tiêu 150 triệu tại cửa hàng đang làm và bán được 90 triệu trong tháng
- **THEN** hệ thống hiện phần trăm đạt của nhân viên là 60%

#### Scenario: Nhân viên đổi cửa hàng giữa tháng
- **WHEN** nhân viên được chia chỉ tiêu ở cửa hàng cũ rồi chuyển sang cửa hàng mới trong cùng tháng và cũng được chia chỉ tiêu ở đó
- **THEN** phần trăm đạt của nhân viên MUST dùng tổng doanh số cá nhân cộng dồn ở cả hai cửa hàng so với tổng hai phần chỉ tiêu đã chia, còn chỉ tiêu và doanh thu của mỗi cửa hàng vẫn giữ nguyên riêng cho cửa hàng đó

#### Scenario: Chưa được chia chỉ tiêu thì không chia cho 0
- **WHEN** nhân viên chưa được chia chỉ tiêu cho tháng đang xem
- **THEN** hệ thống hiện rõ là chưa có chỉ tiêu, không chia cho 0

### Requirement: Mỗi cửa hàng hoặc nhân viên chỉ một chỉ tiêu mỗi tháng
Hệ thống MUST đảm bảo mỗi cửa hàng chỉ có một dòng chỉ tiêu chung (không gán nhân viên) cho mỗi tháng, và mỗi nhân viên chỉ có một dòng chỉ tiêu riêng cho mỗi cửa hàng mỗi tháng.

#### Scenario: Từ chối tạo thêm dòng chỉ tiêu trùng
- **WHEN** đã có chỉ tiêu của một cửa hàng cho một tháng và hệ thống nhận yêu cầu đặt thêm một dòng chỉ tiêu chung khác cho đúng cửa hàng, đúng tháng đó
- **THEN** hệ thống từ chối thao tác, không tạo thêm dòng
