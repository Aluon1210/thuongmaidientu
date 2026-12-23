# phan-cong-nhan-vien Specification

## Purpose

Quy tắc gán nhân viên vào đơn vị: đơn vị đã ngừng hoạt động không nhận phân công mới, phân công đã có được giữ.

## Requirements

### Requirement: Không gán mới vào đơn vị đã ngừng hoạt động

Hệ thống MUST NOT tạo phân công mới, hoặc đổi vai trò của một phân công, tại đơn vị đã ngừng hoạt động. Phép kiểm MUST chạy ở máy chủ. Chỉ xét trạng thái của chính đơn vị, không xét đơn vị cha.

#### Scenario: Chọn đơn vị khi phân công

- **WHEN** người quản lý mở biểu mẫu nhân viên
- **THEN** đơn vị đã ngừng hoạt động không nằm trong danh sách nơi làm

#### Scenario: Dữ liệu gửi lên không qua danh sách chọn

- **WHEN** có yêu cầu gán mới hoặc đổi vai trò tại đơn vị đã ngừng hoạt động
- **THEN** hệ thống từ chối bằng thông báo tiếng Việt
- **Và** mọi phân công đang có giữ nguyên

### Requirement: Giữ phân công cũ khi đơn vị bị tắt

Hệ thống MUST giữ phân công đã có tại đơn vị bị tắt cho tới khi người có quyền tự gỡ.

#### Scenario: Sửa hồ sơ nhân viên có phân công cũ

- **Trước đó** nhân viên đã được phân công tại một đơn vị, sau đó đơn vị bị tắt
- **WHEN** người quản lý sửa hồ sơ và lưu mà không đổi dòng phân công đó
- **THEN** lưu thành công và phân công giữ nguyên
- **Và** biểu mẫu ghi rõ đơn vị đó đã ngừng hoạt động

#### Scenario: Gỡ phân công cũ

- **WHEN** người quản lý bỏ dòng phân công tại đơn vị đã tắt rồi lưu
- **THEN** phân công đó được gỡ
