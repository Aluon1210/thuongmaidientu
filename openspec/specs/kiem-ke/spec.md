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

Phiếu có chênh lệch MUST chờ người có quyền duyệt; người lập và người ghi số đếm cuối MUST NOT tự duyệt, trừ chủ. Khi duyệt MUST cộng phần chênh lệch qua ghi kho chung, không ghi đè bằng số đếm, mỗi phiếu một lần. Không chênh lệch thì hoàn thành ngay.

#### Scenario: Bán khi chờ duyệt

- **WHEN** phiếu thiếu 1 đang chờ duyệt, cửa hàng bán 1, rồi quản lý duyệt
- **THEN** tồn giảm thêm đúng 1 và bằng tổng sổ kho

#### Scenario: Không đủ để trừ

- **WHEN** lúc duyệt tồn còn ít hơn số thiếu
- **THEN** báo lỗi nêu mặt hàng, không ghi gì, phiếu vẫn chờ duyệt

#### Scenario: Hàng thừa không có giá vốn

- **WHEN** đếm thừa một mặt hàng chưa từng có giá vốn ở đâu rồi gửi duyệt
- **THEN** bị từ chối, nêu mặt hàng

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
