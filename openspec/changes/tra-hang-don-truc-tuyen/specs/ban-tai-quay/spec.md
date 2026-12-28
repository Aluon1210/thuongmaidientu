## MODIFIED Requirements

### Requirement: Đổi và trả hàng tại quầy
Hệ thống MUST cho thu ngân đang mở ca trả hàng của đơn đã hoàn thành (đơn tại quầy hoặc đơn đặt trên trang web) trong 7 ngày kể từ lúc hoàn thành, tại đúng cửa hàng đã bán hoặc đã giao, ghi thành một đơn âm trỏ đơn gốc, cộng lại tồn vào cửa hàng đó và hoàn tiền. Số được trả MUST NOT quá số đã mua trừ số đã trả.

#### Scenario: Trả quá số còn lại
- **WHEN** đơn mua 3, đã trả 2 và yêu cầu trả thêm 2
- **THEN** bị từ chối, tồn và tiền không đổi

#### Scenario: Đơn web đã chuyển cửa hàng
- **Trước đó** đơn web được chuyển từ cửa hàng A sang B rồi B giao xong
- **WHEN** trả hàng tại A rồi tại B
- **THEN** A bị từ chối, B nhận trả và tồn cộng vào B

#### Scenario: Quá hạn hoặc khác cửa hàng
- **WHEN** đơn đã quá 7 ngày, thu ngân ở cửa hàng khác, hoặc đơn web chưa giao xong
- **THEN** bị từ chối

#### Scenario: Hai quầy bấm cùng lúc
- **WHEN** hai yêu cầu trả hết cùng một đơn chạy đồng thời
- **THEN** chỉ một yêu cầu thành công

## ADDED Requirements

### Requirement: Hoàn tiền đơn đặt trên trang web
Đơn trả khi nhận MUST hoàn bằng tiền mặt từ ca đang mở. Đơn đã chuyển khoản trước MUST cho chọn chuyển khoản lại (khoản chờ người duyệt trong "Cần hoàn tiền", mặc định) hoặc tiền mặt tại cửa hàng (cũng chờ duyệt). Tổng đã hoàn và đang chờ hoàn MUST NOT vượt số đã thu.

#### Scenario: Đơn QR chọn tiền mặt
- **WHEN** trả hàng đơn web đã trả trước và chọn tiền mặt
- **THEN** hàng vào kho ngay, có khoản chờ duyệt, két và sổ quỹ chưa đổi

#### Scenario: Duyệt rồi đưa tiền
- **WHEN** quản lý của cửa hàng duyệt rồi thu ngân bấm đã đưa tiền
- **THEN** khoản chi gắn ca hôm nay của người bấm và hiện ở sổ quỹ, bấm lần nữa bị từ chối

#### Scenario: Người không được duyệt
- **WHEN** người lập đơn trả (không phải chủ) hoặc người ngoài phạm vi đơn vị bấm duyệt
- **THEN** bị từ chối, khoản giữ nguyên

#### Scenario: Chưa duyệt thì hủy hoặc đổi cách hoàn
- **WHEN** người duyệt hủy khoản hoặc đổi sang chuyển khoản khi chưa đưa tiền
- **THEN** không ghi két; khoản đổi sang chuyển khoản hiện ở "Cần hoàn tiền"

#### Scenario: Đơn trả khi nhận
- **WHEN** trả hàng đơn web đã thu hộ
- **THEN** ca ghi một khoản tiền mặt âm và sổ quỹ có dòng chi

#### Scenario: Đơn QR chọn chuyển khoản
- **WHEN** trả hàng đơn web đã trả bằng QR và chọn chuyển khoản lại
- **THEN** tiền trong két không đổi và có một khoản chờ hoàn để người duyệt đánh dấu đã hoàn

#### Scenario: Điểm, hóa đơn, hoa hồng
- **WHEN** trả hàng đơn web của khách đã được tích điểm
- **THEN** điểm bị thu hồi theo phần trả, có hóa đơn điều chỉnh nối hóa đơn gốc, và không phát sinh hoa hồng
