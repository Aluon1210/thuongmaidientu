# phieu-nhap-hang Specification

## Purpose

Nhập hàng từ nhà cung cấp bằng phiếu: tính tiền và thuế ở máy chủ, hoàn thành thì ghi kho.

## Requirements

### Requirement: Máy chủ tính tiền phiếu

Giá nhập trên phiếu MUST là giá chưa thuế GTGT. Máy chủ MUST tự tính tiền thuế theo từng nhóm thuế suất, làm tròn đến đồng, và `tong_tien` là tiền hàng cộng thuế.

#### Scenario: Hai thuế suất

- **WHEN** phiếu có 10 cái giá 100.000đ thuế 10% và 3 cái giá 15.000đ thuế 8%
- **THEN** tiền thuế là 103.600đ và tổng tiền là 1.148.600đ

### Requirement: Hoàn thành phiếu ghi kho một lần

Hoàn thành phiếu nháp không vượt hạn mức, hoặc duyệt phiếu đang chờ duyệt, MUST tăng tồn, ghi sổ kho theo giá chưa thuế, tính lại giá vốn bình quân và đổi trạng thái trong cùng một giao dịch.

#### Scenario: Giá vốn bình quân

- **WHEN** nhập 10 cái giá 100.000đ rồi 10 cái giá 120.000đ
- **THEN** tồn 20 cái, giá vốn 110.000đ

#### Scenario: Bấm hoàn thành hai lần

- **WHEN** hai yêu cầu hoàn thành cùng một phiếu chạy cùng lúc
- **THEN** tồn chỉ cộng một lần, yêu cầu sau được báo phiếu đã xử lý

### Requirement: Phiếu đã hoàn thành bị khóa

Phiếu đã hoàn thành MUST NOT sửa hay xóa được, kể cả bởi chủ doanh nghiệp.

#### Scenario: Sửa phiếu đã hoàn thành

- **WHEN** lưu lại hoặc xóa một phiếu đã hoàn thành
- **THEN** bị từ chối, tồn và phiếu không đổi

### Requirement: Quyền và phạm vi đơn vị

Lưu và hoàn thành MUST cần quyền tương ứng và đơn vị của phiếu nằm trong phạm vi đang làm việc. Chỉ cửa hàng và kho đang hoạt động nhận được hàng.

#### Scenario: Khác cửa hàng

- **WHEN** người chỉ có phạm vi A01 mở, sửa hoặc hoàn thành phiếu của B01
- **THEN** bị từ chối

### Requirement: Lập phiếu nhập trên màn hình

Người có quyền MUST lập và sửa được bản nháp, thêm mặt hàng bằng cách quét mã hoặc tìm theo tên, và thấy tiền hàng, tiền thuế, tổng tiền trước khi lưu.

#### Scenario: Quét lại mặt hàng đã có

- **WHEN** quét mã của mặt hàng đã có trong phiếu
- **THEN** số lượng dòng đó tăng một, không thêm dòng mới

#### Scenario: Mã lạ

- **WHEN** quét mã không khớp mặt hàng đang bán nào
- **THEN** màn hình báo không tìm thấy và phiếu giữ nguyên

### Requirement: Hoàn thành từ màn hình

Nút "Hoàn thành" MUST lưu dữ liệu đang hiện, hỏi xác nhận rồi mới ghi kho. Phiếu đã hoàn thành MUST chỉ xem được.

#### Scenario: Sửa số lượng rồi hoàn thành ngay

- **WHEN** đổi số lượng trên màn hình và bấm "Hoàn thành" mà chưa bấm lưu
- **THEN** kho tăng theo số đang hiện

#### Scenario: Mở trang sửa của phiếu đã hoàn thành

- **WHEN** bất kỳ ai, kể cả chủ, mở trang sửa của phiếu đã hoàn thành
- **THEN** được chuyển sang trang xem

### Requirement: Phiếu vượt hạn mức phải chờ duyệt

Khi hoàn thành, phiếu có tổng tiền gồm thuế lớn hơn hạn mức trong Cài đặt MUST chuyển sang chờ duyệt, không đổi tồn, không ghi sổ kho và không sửa được.

#### Scenario: Đúng bằng hạn mức

- **WHEN** tổng tiền phiếu bằng hạn mức
- **THEN** phiếu hoàn thành ngay và tồn tăng

#### Scenario: Vượt 1 đồng

- **WHEN** tổng tiền phiếu lớn hơn hạn mức 1đ
- **THEN** phiếu chờ duyệt, tồn không đổi

### Requirement: Duyệt và từ chối phiếu chờ duyệt

Chỉ người được duyệt theo quy tắc duyệt chung MUST duyệt hoặc từ chối được phiếu đang chờ. Người lập và người sửa cuối MUST NOT tự duyệt, trừ chủ. Từ chối MUST kèm lý do và đưa phiếu về bản nháp.

#### Scenario: Tự duyệt

- **WHEN** người lập hoặc người sửa cuối, không phải chủ, duyệt phiếu
- **THEN** bị từ chối, tồn không đổi

#### Scenario: Từ chối

- **WHEN** quản lý từ chối kèm lý do
- **THEN** phiếu về bản nháp, giữ lý do, sửa và gửi lại được

#### Scenario: Hai người cùng duyệt

- **WHEN** hai yêu cầu duyệt cùng một phiếu chạy cùng lúc
- **THEN** tồn chỉ cộng một lần

#### Scenario: Khác cửa hàng

- **WHEN** quản lý cửa hàng A01 duyệt phiếu của B01
- **THEN** bị từ chối

### Requirement: Duyệt và từ chối trên màn hình

Trang xem phiếu chờ duyệt MUST có nút "Duyệt" và "Từ chối" cho người được duyệt, ẩn với người khác. Hai nút MUST chỉ tác động lên đúng bản phiếu người đó đang xem.

#### Scenario: Người lập không được duyệt

- **WHEN** người lập, không phải chủ, mở phiếu chờ duyệt của mình
- **THEN** không thấy nút "Duyệt" và "Từ chối"

#### Scenario: Phiếu đổi sau khi mở trang

- **WHEN** phiếu bị người khác xử lý hoặc sửa rồi gửi lại, sau đó bấm "Duyệt" trên trang cũ
- **THEN** màn hình báo phiếu đã đổi, kho không tăng

### Requirement: Người lập biết phiếu đang ở đâu

Màn hình MUST nói đúng kết quả của "Hoàn thành" và MUST hiện lý do, người, giờ từ chối trên phiếu bị trả về bản nháp.

#### Scenario: Hoàn thành phiếu vượt hạn mức

- **WHEN** bấm "Hoàn thành" phiếu có tổng vượt hạn mức
- **THEN** câu xác nhận và thông báo nói phiếu chờ duyệt, hàng chưa vào kho

#### Scenario: Mở lại phiếu bị từ chối

- **WHEN** mở phiếu vừa bị từ chối
- **THEN** thấy lý do, người và giờ từ chối

### Requirement: Hủy phiếu nhập bản nháp

Người được sửa phiếu nhập trong phạm vi MUST hủy được phiếu còn bản nháp. Phiếu đã hủy MUST NOT đổi tồn, sửa hay hoàn thành được. Phiếu chờ duyệt hoặc đã hoàn thành MUST NOT hủy được.

#### Scenario: Hủy phiếu lập thừa

- **WHEN** người lập bấm "Hủy phiếu" trên phiếu bản nháp và xác nhận
- **THEN** phiếu thành "Đã hủy", tồn và sổ kho không đổi

#### Scenario: Phiếu đã hoàn thành

- **WHEN** hủy phiếu đã hoàn thành
- **THEN** bị từ chối, tồn giữ nguyên
