# Đặc tả thay đổi

## Purpose

Lưu khách hàng thân thiết dùng chung mọi chuỗi, nhận diện bằng số điện thoại, liên kết với tài khoản trang web và sổ điểm tích, đổi điểm.

## ADDED Requirements

### Requirement: Khách nhận diện bằng số điện thoại không trùng

Khách hàng MUST dùng chung toàn doanh nghiệp và được nhận diện bằng số điện thoại. Cơ sở dữ liệu MUST từ chối hai khách cùng số điện thoại.

#### Scenario: Trùng số điện thoại

- **Trước đó** đã có khách số "0901234567"
- **WHEN** lưu thêm một khách số "0901234567"
- **THEN** cơ sở dữ liệu từ chối bản ghi thứ hai

### Requirement: Liên kết tài khoản trang web

Khách hàng MUST có thể liên kết với tối đa một tài khoản trang web, và một tài khoản chỉ liên kết với tối đa một khách. Khi tài khoản trang web bị xóa, khách hàng và lịch sử mua MUST còn nguyên, chỉ mất liên kết.

#### Scenario: Khách xóa tài khoản trang web

- **Trước đó** khách đã liên kết tài khoản trang web và có đơn hàng
- **WHEN** khách tự xóa tài khoản trang web
- **THEN** khách hàng và các đơn vẫn còn, liên kết tài khoản để trống

### Requirement: Sổ điểm ghi mọi lần điểm thay đổi

Mỗi lần điểm của khách thay đổi MUST có một dòng sổ điểm gồm số điểm cộng hoặc trừ, đơn liên quan nếu có, lý do và người thực hiện. Số điểm hiện có MUST bằng tổng sổ điểm; hệ thống MUST NOT lưu số dư điểm ở chỗ khác.

#### Scenario: Tích, đổi rồi trả hàng

- **Trước đó** khách được cộng 50 điểm từ một đơn và dùng 20 điểm ở đơn sau
- **WHEN** khách trả lại hàng của đơn đầu, bị trừ 10 điểm
- **THEN** sổ điểm có ba dòng +50, -20, -10 và số điểm hiện có là 20

### Requirement: Hạng thành viên tính từ đơn hàng

Hạng thành viên MUST được tính từ tổng các đơn hoàn thành (đã trừ đơn trả) của khách trong 12 tháng gần nhất, so với mốc hạng trong Cài đặt. Hệ thống MUST NOT lưu hạng thành viên thành một cột riêng.

#### Scenario: Khách rớt hạng khi chi tiêu cũ quá 12 tháng

- **Trước đó** mốc hạng Vàng là 20 triệu và khách chỉ có đơn 25 triệu cách đây 13 tháng
- **WHEN** xem hạng của khách
- **THEN** khách không còn hạng Vàng

### Requirement: Không xóa khách đã có đơn hoặc điểm

Cơ sở dữ liệu MUST chặn xóa khách hàng đã có đơn hoặc dòng sổ điểm.

#### Scenario: Xóa khách đã mua hàng

- **Trước đó** khách đã có một đơn
- **WHEN** xóa khách đó
- **THEN** cơ sở dữ liệu từ chối việc xóa
