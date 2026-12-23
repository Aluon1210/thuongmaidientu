## ADDED Requirements

### Requirement: Một chỗ ghi kho dùng chung

Mọi thay đổi số lượng tồn từ chứng từ MUST đi qua `GhiKho`, trong cùng giao dịch cơ sở dữ liệu với chứng từ. Số lượng tồn MUST NOT xuống dưới 0. Một lần ghi có dòng bị từ chối thì MUST NOT ghi dòng nào.

#### Scenario: Nhập thêm làm đổi giá vốn bình quân

- **Trước đó** đơn vị có 5 cái, giá vốn bình quân 1.000đ
- **WHEN** nhập thêm 5 cái giá 2.000đ
- **THEN** tồn là 10, giá vốn bình quân 1.500đ và sổ kho có thêm một dòng +5

#### Scenario: Xuất quá số còn

- **Trước đó** đơn vị có 5 cái món A và 5 cái món B
- **WHEN** một chứng từ xuất 1 cái món A và 6 cái món B
- **THEN** hệ thống từ chối, tồn và sổ kho của cả hai món không đổi

#### Scenario: Ghi cho một đơn vị

- **WHEN** xuất hàng của cửa hàng A02
- **THEN** tồn của cửa hàng B01 không đổi

### Requirement: Ghi cùng lúc không làm sai tồn

Khi nhiều người ghi cùng một dòng tồn một lúc, hệ thống MUST cho kết quả như khi họ làm lần lượt.

#### Scenario: Nhiều đơn cùng lấy một món

- **Trước đó** cửa hàng còn 5 cái và có bốn đơn, mỗi đơn 2 cái
- **WHEN** bốn đơn được xác nhận cùng lúc
- **THEN** hai đơn thành công, hai đơn bị báo không đủ hàng, tồn còn 1

#### Scenario: Hai người cùng nhập tồn đầu kỳ

- **WHEN** hai người cùng nhập tồn đầu kỳ cho một biến thể ở một đơn vị
- **THEN** chỉ một lần được ghi, người còn lại nhận câu báo đã nhập
