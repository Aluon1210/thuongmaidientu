# cua-hang-nhan-don Specification

## Purpose

Chỉ cửa hàng được cấp trên bật mới nhận đơn từ trang web, trong bán kính giao chỉnh được ở Cài đặt.

## Requirements

### Requirement: Cửa hàng chưa bật không nhận đơn web

Cửa hàng mới MUST mặc định tắt "Nhận đơn trực tuyến". Cửa hàng tắt, hoặc ngày bắt đầu nhận đơn còn ở sau hôm nay, MUST NOT được gán đơn web khi đặt, khi chuyển tay, khi tự chuyển vì bị từ chối, và MUST NOT được tính là nơi còn hàng trên trang web. Bán tại quầy MUST NOT bị ảnh hưởng.

#### Scenario: Đặt hàng khi cửa hàng gần nhất chưa bật

- **WHEN** cửa hàng gần nhất đủ hàng nhưng chưa bật
- **THEN** đơn được gán cho cửa hàng đã bật xa hơn, hoặc không tạo đơn nếu không còn cửa hàng nào

#### Scenario: Chuyển đơn

- **WHEN** nhân viên chuyển đơn, hoặc cửa hàng từ chối đơn
- **THEN** cửa hàng chưa bật không nằm trong danh sách nhận và không nhận đơn

#### Scenario: Còn hàng trên trang web

- **WHEN** chỉ cửa hàng chưa bật còn hàng
- **THEN** trang báo tạm hết hàng

#### Scenario: Đến ngày bắt đầu

- **WHEN** cửa hàng đã bật và ngày bắt đầu là hôm nay hoặc đã qua
- **THEN** cửa hàng nhận đơn web

### Requirement: Chỉ cấp trên được bật

Chỉ chủ hoặc người sửa được đơn vị và đang làm ở cấp trên cửa hàng MUST đổi được cờ và ngày.

#### Scenario: Quản lý của chính cửa hàng

- **WHEN** quản lý đang làm tại cửa hàng sửa cửa hàng đó và gửi giá trị bật
- **THEN** cờ giữ nguyên

### Requirement: Bán kính giao chỉnh trong Cài đặt

Trang Cài đặt MUST có số km giao hàng, nguyên dương, mặc định 100. Cửa hàng cách nơi nhận từ số này trở lên MUST NOT nhận đơn.

#### Scenario: Đổi bán kính

- **WHEN** chủ đổi bán kính và lưu
- **THEN** lần đặt hàng, chuyển đơn và xem hàng ngay sau đó dùng số mới

#### Scenario: Số không hợp lệ

- **WHEN** nhập 0 hoặc để trống
- **THEN** không lưu và báo lỗi tại ô
