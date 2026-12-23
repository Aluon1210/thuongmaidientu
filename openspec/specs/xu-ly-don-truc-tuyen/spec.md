# Xử lý đơn trực tuyến

## Purpose

Quy định cách cửa hàng được báo, xem và xử lý đơn đặt trên trang web trong trang quản trị.

## Requirements

### Requirement: Cửa hàng chỉ thấy đơn trong phạm vi đơn vị đang làm

Trang đơn trực tuyến MUST cần quyền xem đơn và chỉ gồm đơn trực tuyến của đơn vị đang làm cùng các đơn vị con. Đơn ngoài phạm vi MUST NOT mở được bằng đường dẫn trực tiếp.

#### Scenario: Danh sách theo cửa hàng

- **Trước đó** có đơn chờ xác nhận ở A01 và ở A02
- **WHEN** thu ngân đang làm ở A02 mở trang đơn trực tuyến
- **THEN** chỉ thấy đơn của A02

#### Scenario: Mở đơn của cửa hàng khác

- **WHEN** thu ngân A02 mở đường dẫn của một đơn A01
- **THEN** trang báo không tìm thấy

#### Scenario: Cấp trên xem nhiều cửa hàng

- **WHEN** quản lý Chuỗi A mở trang đơn trực tuyến
- **THEN** thấy đơn của mọi cửa hàng thuộc Chuỗi A, kèm tên cửa hàng, và không thấy đơn của Chuỗi B

#### Scenario: Không có quyền

- **WHEN** nhân viên không có quyền xem đơn mở trang đơn trực tuyến
- **THEN** hệ thống từ chối và thanh bên không hiện mục này

#### Scenario: Chưa có đơn

- **WHEN** không có đơn nào ở trạng thái đang lọc
- **THEN** trang báo chưa có đơn

### Requirement: Cửa hàng được báo đơn mới

Đặt hàng thành công MUST tạo thông báo trong trang quản trị cho mọi nhân viên đang làm việc có phân công **tại cửa hàng được gán** với quyền xử lý đơn. Cửa hàng không có người như vậy thì MUST báo cho chủ doanh nghiệp. Lỗi khi tạo thông báo MUST NOT làm hỏng việc đặt hàng.

#### Scenario: Có đơn mới

- **WHEN** khách đặt đơn được gán cho A02
- **THEN** thu ngân A02 có thông báo mới ghi mã đơn, cửa hàng, tổng tiền và liên kết mở đơn
- **Và** nhân viên chỉ làm ở A01 không có thông báo

#### Scenario: Cửa hàng chưa có người xử lý đơn

- **WHEN** đơn được gán cho cửa hàng không có nhân viên nào có quyền xử lý đơn
- **THEN** chủ doanh nghiệp nhận thông báo

#### Scenario: Số đơn chờ

- **Trước đó** A02 có hai đơn chờ xác nhận
- **WHEN** thu ngân A02 mở một trang bất kỳ trong `/admin`
- **THEN** mục "Đơn trực tuyến" hiện số 2

### Requirement: Xác nhận đơn thì giao cho nhân viên và trừ tồn

Người có quyền xử lý MUST xác nhận được đơn `cho_xac_nhan` bằng cách chọn một nhân viên đang làm việc có phân công tại cửa hàng đó làm người giao. Xác nhận MUST chuyển đơn sang `dang_giao`, ghi người giao và thời điểm bắt đầu giao, trừ tồn cửa hàng, ghi sổ kho và ghi giá vốn bình quân lúc này vào dòng đơn. Tất cả MUST xảy ra cùng nhau hoặc không xảy ra.

#### Scenario: Xác nhận thành công

- **Trước đó** A02 còn 5 cái của một biến thể, đơn đặt 2 cái
- **WHEN** thu ngân A02 xác nhận và chọn Minh đi giao
- **THEN** đơn đang giao, người giao là Minh, tồn còn 3, sổ kho có dòng -2 trỏ về đơn với tồn sau là 3

#### Scenario: Không đủ tồn

- **Trước đó** A02 còn 1 cái, đơn đặt 2 cái
- **WHEN** thu ngân xác nhận
- **THEN** hệ thống từ chối, nêu tên món và số còn lại, đơn vẫn chờ xác nhận, tồn không đổi

#### Scenario: Chưa chọn người giao

- **WHEN** thu ngân xác nhận mà không chọn người giao
- **THEN** hộp thoại báo lỗi tại ô người giao và đơn không đổi

### Requirement: Ghi số sê-ri cho hàng bảo hành

Lúc xác nhận và lúc giao xong, người xử lý MUST nhập được số sê-ri hoặc IMEI cho từng dòng hàng bảo hành. Ô này không bắt buộc.

#### Scenario: Quét sê-ri lúc xác nhận

- **WHEN** đơn có hai máy bảo hành và thu ngân quét hai số sê-ri khi xác nhận
- **THEN** mỗi dòng lưu đúng số sê-ri của nó

#### Scenario: Nhập bù lúc giao xong

- **Trước đó** đơn đang giao còn một dòng chưa có sê-ri
- **WHEN** thu ngân nhập sê-ri khi báo đã giao
- **THEN** dòng đơn lưu số đó

### Requirement: Giao xong thì thu tiền và ghi hạn bảo hành

Người có quyền xử lý MUST báo được đơn `dang_giao` đã giao và đã thu tiền. Thao tác MUST chuyển đơn sang `hoan_thanh`, ghi thời điểm hoàn thành, chuyển lần thanh toán thu hộ sang `da_thanh_toan` với người thu là người giao, thời điểm thu và ca đang mở của người giao nếu có, và ghi hạn bảo hành cho từng dòng hàng bảo hành bằng ngày hoàn thành theo giờ Việt Nam cộng số tháng bảo hành của sản phẩm.

#### Scenario: Giao xong đơn có hàng bảo hành

- **Trước đó** đơn đang giao có một máy bảo hành 12 tháng và một ốp không bảo hành
- **WHEN** thu ngân báo đã giao ngày 25/12/2026
- **THEN** đơn hoàn thành, đã thu đủ tổng tiền, máy có hạn 25/12/2027, ốp không có hạn
- **Và** khách thấy trạng thái và hạn bảo hành đó ở lịch sử đơn hàng

#### Scenario: Người giao đang mở ca

- **Trước đó** người giao có một ca đang mở ở cửa hàng
- **WHEN** đơn được báo đã giao
- **THEN** lần thanh toán thu hộ thuộc ca đó

### Requirement: Giao không thành thì nhập hàng về

Người có quyền xử lý MUST báo được đơn `dang_giao` giao không thành, kèm lý do, khi hàng đã mang về. Thao tác MUST chuyển đơn sang `giao_that_bai`, cộng lại tồn, ghi sổ kho và đánh dấu lần thanh toán thu hộ `that_bai`.

#### Scenario: Khách không nhận hàng

- **Trước đó** đơn đang giao 2 cái, tồn cửa hàng còn 3
- **WHEN** thu ngân báo giao không thành với lý do "khách không nhận"
- **THEN** tồn là 5, sổ kho có dòng +2 trỏ về đơn, đơn lưu lý do, không ghi tiền đã thu

#### Scenario: Thiếu lý do

- **WHEN** thu ngân báo giao không thành mà để trống lý do
- **THEN** đơn không đổi và hộp thoại báo lỗi

### Requirement: Hủy đơn chưa giao

Người có quyền xử lý MUST hủy được đơn `cho_xac_nhan` kèm lý do. Đơn MUST lưu người hủy, thời điểm, lý do; lần thanh toán thu hộ thành `that_bai`; tồn kho không đổi. Đơn thu hộ chưa thu tiền nên không cần duyệt.

#### Scenario: Hủy vì hết hàng

- **WHEN** thu ngân hủy đơn chờ xác nhận với lý do "hết hàng"
- **THEN** đơn đã hủy, lưu lý do, tồn kho không đổi

#### Scenario: Đơn đã đi giao

- **WHEN** người dùng mở đơn đang giao
- **THEN** không có nút hủy, chỉ có "Đã giao, đã thu tiền" và "Giao không thành"

### Requirement: Mỗi bước chỉ làm được một lần và có ghi lại

Mỗi thao tác MUST chỉ chạy khi đơn còn đúng trạng thái trước đó, MUST kiểm tra quyền và phạm vi ở phía máy chủ, và MUST ghi ai đã làm gì, lúc nào.

#### Scenario: Hai người cùng xử lý

- **Trước đó** hai thu ngân cùng mở một đơn chờ xác nhận
- **WHEN** người thứ nhất xác nhận rồi người thứ hai bấm xác nhận hoặc hủy
- **THEN** người thứ hai được báo đơn đã được xử lý, tồn chỉ bị trừ một lần

#### Scenario: Chỉ có quyền xem

- **WHEN** kế toán mở chi tiết đơn
- **THEN** thấy thông tin đơn và không có nút xử lý nào

### Requirement: Khách tự hủy đơn chưa được xác nhận

Tài khoản đã đặt đơn trên trang web MUST hủy được đơn đó khi đơn còn `cho_xac_nhan`, không bắt buộc nêu lý do. Đơn MUST lưu người hủy, thời điểm, lý do "Khách tự hủy" (kèm lý do khách chọn nếu có); lần thanh toán thu hộ thành `that_bai`; tồn kho không đổi. Người khác, kể cả người xem được đơn nhờ trùng số điện thoại, MUST NOT hủy được. Máy chủ MUST kiểm tra lại quyền và trạng thái trên dòng đơn đã khóa.

#### Scenario: Khách hủy đơn của mình

- **WHEN** khách hủy đơn đang chờ xác nhận mà không chọn lý do
- **THEN** đơn đã hủy, ghi "Khách tự hủy", tồn kho không đổi

#### Scenario: Cửa hàng đã xác nhận trước

- **WHEN** khách bấm hủy trên trang mở từ trước, sau khi cửa hàng đã xác nhận
- **THEN** đơn giữ trạng thái đang giao và khách được báo không hủy được nữa

#### Scenario: Hai bên bấm cùng lúc

- **WHEN** khách hủy và thu ngân xác nhận cùng một đơn cùng lúc
- **THEN** đúng một bên thành công, bên kia bị từ chối, tồn khớp sổ kho

#### Scenario: Đơn của người khác

- **WHEN** một tài khoản không đặt đơn gọi thao tác hủy
- **THEN** bị từ chối và đơn không đổi

### Requirement: Cửa hàng được báo khi khách hủy

Khách hủy đơn MUST tạo thông báo trong trang quản trị cho đúng nhóm người nhận thông báo đơn mới của cửa hàng đó. Lỗi khi tạo thông báo MUST NOT làm hỏng việc hủy.

#### Scenario: Khách hủy đơn của A02

- **WHEN** khách hủy đơn được gán cho A02
- **THEN** thu ngân hoặc quản lý A02 có thông báo "Khách hủy đơn" kèm mã đơn và liên kết mở đơn
