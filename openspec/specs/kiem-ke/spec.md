# kiem-ke Specification

## Purpose

Quy định việc đếm hàng thực tế ở cửa hàng và kho, duyệt chênh lệch rồi đưa vào tồn mà không làm sai các lần bán diễn ra trong lúc đó.

## Requirements

### Requirement: Phiếu kiểm kê chụp số hệ thống

Người có quyền MUST lập được phiếu kiểm kê cho cửa hàng hoặc kho đang hoạt động trong phạm vi; phiếu MUST chép số hệ thống của mọi dòng tồn lúc bắt đầu, số đếm để trống. Mỗi đơn vị MUST chỉ có một phiếu đang mở.

#### Scenario: Bắt đầu đếm

- **WHEN** thủ kho A01 lập phiếu kiểm kê
- **THEN** phiếu có một dòng cho mỗi dòng tồn của A01, kèm số hệ thống, chưa đếm

#### Scenario: Đã có phiếu đang mở hoặc ngoài phạm vi

- **WHEN** lập phiếu thứ hai cho A01, hoặc thủ kho A01 lập phiếu cho B01
- **THEN** bị từ chối

### Requirement: Chênh lệch tính tại lúc đếm

Chênh lệch MUST bằng số đếm trừ số hệ thống lúc đếm. Mặt hàng chưa đếm MUST NOT bị đổi tồn; đếm được 0 là thiếu hết.

#### Scenario: Bán trong lúc đang đếm

- **WHEN** chụp 10, bán 1, rồi đếm được 9
- **THEN** chênh lệch là 0

### Requirement: Chênh lệch phải duyệt mới vào tồn

Phiếu có chênh lệch MUST chờ người có quyền duyệt; người lập và mọi người từng ghi số đếm trên phiếu (kể cả số đã bị người khác ghi tiếp, bỏ đếm hoặc bị từ chối) MUST NOT tự duyệt, tự từ chối, trừ chủ. Khi duyệt MUST cộng phần chênh lệch qua ghi kho chung, không ghi đè bằng số đếm, mỗi phiếu một lần. Không chênh lệch thì hoàn thành ngay.

#### Scenario: Bán khi chờ duyệt

- **WHEN** phiếu thiếu 1 đang chờ duyệt, cửa hàng bán 1, rồi quản lý duyệt
- **THEN** tồn giảm thêm đúng 1 và bằng tổng sổ kho

#### Scenario: Không đủ để trừ

- **WHEN** lúc duyệt tồn còn ít hơn số thiếu
- **THEN** báo lỗi nêu mặt hàng, không ghi gì, phiếu vẫn chờ duyệt

#### Scenario: Hàng thừa không có giá vốn

- **WHEN** đếm thừa một mặt hàng chưa từng có giá vốn ở đâu rồi gửi duyệt
- **THEN** bị từ chối, nêu mặt hàng

#### Scenario: Người đếm trước bấm duyệt

- **Trước đó** quản lý đếm một mặt hàng, sau đó thủ kho đếm tiếp mặt hàng đó và gửi
- **WHEN** quản lý đó bấm duyệt hoặc từ chối
- **THEN** bị từ chối, phiếu vẫn chờ duyệt và không nằm trong danh sách chờ của họ

### Requirement: Ghi số đếm không làm mất số của người khác

Cộng dồn số đếm MUST cộng vào số đang lưu kể cả khi nhiều người cùng cộng. Ghi số tổng kèm số người dùng đang thấy MUST bị từ chối toàn bộ nếu số đang lưu đã khác.

#### Scenario: Hai người cùng quét một mặt hàng

- **WHEN** hai người cùng cộng 1 vào một mặt hàng
- **THEN** số đếm tăng 2

#### Scenario: Màn hình đã cũ

- **WHEN** ghi số tổng với số đang thấy khác số đang lưu
- **THEN** bị từ chối, không dòng nào được ghi

### Requirement: Đếm trên màn hình

Người được đếm MUST đếm được bằng máy quét hoặc gõ số, và MUST phân biệt được "chưa đếm" với "đếm được 0".

#### Scenario: Quét trùng mã

- **WHEN** quét cùng một mã hai lần
- **THEN** dòng đó có số đếm 2

#### Scenario: Mã lạ

- **WHEN** quét mã không có trong danh mục
- **THEN** màn hình báo rõ và số đã đếm giữ nguyên

#### Scenario: Người khác vừa đếm

- **WHEN** gõ số cho dòng đã bị người khác đổi
- **THEN** không ghi và yêu cầu xem lại

### Requirement: Thấy chỗ lệch trước khi gửi

Trước khi gửi, màn hình MUST liệt kê mặt hàng lệch (hệ thống, đếm được, chênh) và số mặt hàng chưa đếm, không kèm giá vốn.

#### Scenario: Gửi phiếu lệch

- **WHEN** người đếm bấm "Gửi"
- **THEN** danh sách lệch hiện ra trước khi xác nhận

### Requirement: Sổ kho mở được phiếu kiểm kê

Dòng sổ kho của phiếu kiểm kê MUST mở được phiếu khi người xem được xem phiếu đó.

#### Scenario: Ngoài quyền

- **WHEN** người xem sổ không có quyền xem phiếu
- **THEN** dòng không có liên kết

### Requirement: Nhắc kiểm kê mỗi nửa tháng

Hệ thống MUST nhắc người lập phiếu ở cửa hàng chưa kiểm kê vào giữa tháng và cuối tháng, và MUST NOT nhắc cửa hàng đã gửi phiếu trong kỳ.

#### Scenario: Cửa hàng đã làm

- **WHEN** cửa hàng có phiếu chờ duyệt hoặc hoàn thành lập trong kỳ
- **THEN** không ai ở cửa hàng đó bị nhắc

#### Scenario: Cửa hàng chưa làm

- **WHEN** đến ngày nhắc mà cửa hàng chỉ có phiếu đang đếm hoặc chưa có phiếu
- **THEN** người được lập phiếu tại cửa hàng nhận chuông

### Requirement: Cấp trên thấy cửa hàng chưa kiểm kê

Người xem được phiếu kiểm kê MUST thấy trên trang Tổng quan các cửa hàng chưa kiểm kê trong phạm vi của mình.

#### Scenario: Phạm vi

- **WHEN** quản lý một cửa hàng mở trang Tổng quan
- **THEN** không thấy cửa hàng ngoài phạm vi

### Requirement: Hàng chưa vào sổ thì chưa kiểm kê

Hệ thống MUST từ chối ghi số đếm, gửi và duyệt phiếu kiểm kê khi một mặt hàng đã đếm còn nằm trên phiếu nhập bản nháp hoặc chờ duyệt của đơn vị đó, hoặc trên phiếu chuyển đang chuyển đến đơn vị đó. Lỗi MUST nêu mặt hàng và phiếu đang chặn. Mặt hàng không nằm trên các phiếu đó MUST đếm được bình thường.

#### Scenario: Còn phiếu nhập dở

- **Trước đó** đơn vị có phiếu nhập bản nháp chứa một mặt hàng
- **WHEN** người đếm ghi số đếm cho mặt hàng đó
- **THEN** bị từ chối, lỗi nêu số phiếu nhập, không số nào được ghi

#### Scenario: Phiếu lập sau khi đã đếm

- **Trước đó** mặt hàng đã có số đếm, sau đó mới lập phiếu nhập chứa nó
- **WHEN** gửi hoặc duyệt phiếu kiểm kê
- **THEN** bị từ chối, tồn không đổi

#### Scenario: Hàng chuyển đến chưa nhận

- **Trước đó** có phiếu chuyển đang chuyển đến đơn vị
- **WHEN** đếm mặt hàng trên phiếu đó
- **THEN** bị từ chối cho đến khi đơn vị nhận hàng

#### Scenario: Xong phiếu rồi đếm

- **WHEN** hoàn thành phiếu nhập rồi đếm đúng số thực có, gửi phiếu kiểm kê
- **THEN** tồn bằng số thực có, hàng chỉ được cộng một lần

### Requirement: Hàng vào sổ sau lúc đếm thì phải đếm lại

Hệ thống MUST từ chối gửi và duyệt phiếu kiểm kê khi một mặt hàng đã đếm được cộng tồn ở đơn vị đó (phiếu nhập, nhận chuyển, tồn đầu kỳ) sau lúc đếm. Lỗi MUST nêu mặt hàng và chứng từ. Bán hàng và hàng trả từ đơn MUST NOT chặn. Quét cộng dồn MUST NOT làm mất việc chặn này.

#### Scenario: Nhập hàng giữa lúc đếm và lúc duyệt

- **Trước đó** mặt hàng đã đếm, sau đó một phiếu nhập hoặc phiếu nhận chuyển chứa nó được hoàn thành
- **WHEN** gửi hoặc duyệt phiếu kiểm kê
- **THEN** bị từ chối, tồn không đổi, lỗi nêu số phiếu

#### Scenario: Đếm lại

- **WHEN** xóa số đã đếm, đếm lại rồi gửi
- **THEN** gửi được, hàng chỉ được cộng một lần

#### Scenario: Nhập hàng sau khi đã duyệt

- **Trước đó** phiếu kiểm kê đã duyệt
- **WHEN** hoàn thành phiếu nhập
- **THEN** tồn cộng đúng số nhập
