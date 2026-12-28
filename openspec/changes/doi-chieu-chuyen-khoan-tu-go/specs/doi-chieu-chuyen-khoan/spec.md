## ADDED Requirements

### Requirement: Mã giao dịch gõ tay không trùng
Mã giao dịch chuyển khoản thu gõ tay MUST không trùng trong toàn công ty sau khi bỏ khoảng trắng và không phân biệt hoa thường, kể cả với mã đã ghi ở `thanh_toan`. Khi từ chối, hệ thống MUST nêu đơn đã dùng mã đó nếu có.

#### Scenario: Khác hoa thường và khoảng trắng
- **Trước đó** đơn DH000001 đã dùng mã `FT0001`
- **WHEN** thu ngân ở cửa hàng khác gõ ` ft 0001 `
- **THEN** bị từ chối, thông báo có "DH000001", không ghi gì

#### Scenario: Hai người gõ cùng lúc
- **WHEN** hai thu ngân ghi cùng một mã cùng lúc
- **THEN** chỉ một khoản được ghi

#### Scenario: Dùng lại mã đã ghi hoàn tiền
- **WHEN** thu ngân gõ mã đã ghi cho một khoản hoàn tiền
- **THEN** bị từ chối

### Requirement: Đối chiếu khoản gõ tay
Khoản chuyển khoản gõ tay đã gắn đơn MUST hiện ở trang đối chiếu. Người có `XuLy:TienVe` đang làm ở đơn vị gốc MUST đánh dấu được "Đã khớp sao kê" hoặc "Không thấy tiền" kèm ghi chú; hệ thống MUST lưu người, giờ và MUST NOT đổi số tiền, đơn, thanh toán hay tiền két.

#### Scenario: Kế toán đánh dấu khớp
- **WHEN** kế toán bấm "Đã khớp sao kê"
- **THEN** khoản ghi người và giờ, rời danh sách mặc định

#### Scenario: Không thấy tiền
- **WHEN** kế toán bấm "Không thấy tiền" và ghi chú
- **THEN** khoản hiện trạng thái đó cho quản lý và chủ; đơn vẫn hoàn thành

#### Scenario: Thiếu ghi chú
- **WHEN** bấm "Không thấy tiền" mà bỏ trống ghi chú
- **THEN** bị từ chối

#### Scenario: Đã khớp thì không đổi
- **WHEN** đánh dấu lại một khoản đã khớp
- **THEN** không đổi gì

### Requirement: Phạm vi xem và thao tác
Quản lý cửa hàng MUST chỉ thấy khoản của đơn trong phạm vi đơn vị mình và MUST NOT đánh dấu được. Người không có `XuLy:TienVe` MUST NOT vào được trang.

#### Scenario: Thu ngân mở thẳng trang
- **WHEN** thu ngân mở đường dẫn trang đối chiếu
- **THEN** bị từ chối

#### Scenario: Ngoài phạm vi
- **WHEN** quản lý cửa hàng A xem trang khi có khoản của cửa hàng B
- **THEN** không thấy khoản đó và không thao tác được

#### Scenario: Danh sách rỗng
- **WHEN** không có khoản nào cần đối chiếu
- **THEN** trang ghi "Không có khoản nào cần đối chiếu"

### Requirement: Ngân hàng báo lại thì tự khớp
Khi báo tự động trùng mã và đúng số tiền của một khoản gõ tay chưa khớp, hệ thống MUST đánh dấu khoản đó đã khớp mà MUST NOT ghi thêm khoản.

#### Scenario: Báo đúng số tiền
- **WHEN** ngân hàng báo mã `FT0001` đúng số tiền đã gõ
- **THEN** khoản thành "Đã khớp", người đối chiếu để trống
