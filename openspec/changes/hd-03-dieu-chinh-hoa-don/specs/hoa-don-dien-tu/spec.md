## ADDED Requirements

### Requirement: Điều chỉnh khi trả hàng và hủy đơn
Khi đơn đã phát hành hóa đơn bị trả hoặc hủy, hệ thống MUST lập hóa đơn điều chỉnh giảm nối với hóa đơn gốc và tham chiếu ký hiệu, số, ngày của hóa đơn gốc. Tổng giảm MUST NOT vượt giá trị hóa đơn gốc. Lỗi gửi MUST NOT làm hỏng việc trả, hủy.

#### Scenario: Trả nhiều lần
- **WHEN** khách trả hai lần trên một đơn
- **THEN** có hai hóa đơn điều chỉnh, đúng số lượng từng lần, cùng nối về hóa đơn gốc

#### Scenario: Hủy toàn bộ
- **WHEN** thu ngân hủy đơn đã phát hành hóa đơn
- **THEN** có một hóa đơn điều chỉnh giảm toàn bộ

#### Scenario: Gửi hỏng
- **WHEN** đường truyền hỏng lúc gửi hóa đơn điều chỉnh
- **THEN** đơn trả vẫn hoàn thành, gửi lại sau chỉ ra một hóa đơn

#### Scenario: Bấm cùng lúc
- **WHEN** hai nơi cùng gửi hoặc sự kiện phát lại
- **THEN** mỗi lần trả, hủy chỉ có một hóa đơn điều chỉnh

### Requirement: Hóa đơn gốc chưa phát hành
Khi hóa đơn gốc chưa phát hành hoặc bị từ chối, hệ thống MUST NOT lập điều chỉnh mà MUST sửa nội dung hóa đơn gốc theo phần còn lại, hoặc bỏ hóa đơn gốc khi không còn món nào.

#### Scenario: Trả một phần trước khi phát hành
- **WHEN** hóa đơn gốc đang lỗi và khách trả một món, rồi gốc được gửi lại
- **THEN** chỉ có hóa đơn gốc với số lượng còn lại

#### Scenario: Hủy trước khi phát hành
- **WHEN** hóa đơn gốc đang lỗi và đơn bị hủy
- **THEN** không có hóa đơn nào được gửi

### Requirement: Chọn cách điều chỉnh bằng cấu hình
Cấu hình `cach_dieu_chinh` MUST chọn được điều chỉnh hoặc thay thế. Một hóa đơn gốc MUST NOT trộn hai cách.

#### Scenario: Thay thế
- **WHEN** cấu hình là `thay_the` và khách trả hai lần
- **THEN** lần đầu thay thế hóa đơn gốc bằng phần còn lại, lần sau thay thế hóa đơn thay thế trước

### Requirement: Xem hóa đơn điều chỉnh trong quản trị
Trang hóa đơn điện tử MUST hiện hóa đơn điều chỉnh ngay dưới hóa đơn gốc, ghi rõ tham chiếu, theo quyền `XuLy:HoaDon` và phạm vi đơn vị. Mặc định MUST chỉ hiện hóa đơn chưa gửi được.

#### Scenario: Lọc đã phát hành
- **WHEN** kế toán lọc "Đã phát hành"
- **THEN** dòng điều chỉnh nằm ngay dưới hóa đơn gốc và không có nút "Gửi lại"
