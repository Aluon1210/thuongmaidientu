# danh-gia-san-pham Specification

## Purpose

Quy định gửi, duyệt, trả lời đánh giá sản phẩm và giữ kín email người gửi.

## Requirements

### Requirement: Đánh giá phải duyệt mới hiện
Khách MUST gửi được đánh giá 1–5 sao cho sản phẩm đang hiện trên trang web; đánh giá MUST NOT hiện hay tính điểm trước khi được duyệt. Email của người gửi MUST NOT xuất hiện trên trang web, trong dữ liệu trả về hay nhật ký.

#### Scenario: Gửi rồi duyệt
- **WHEN** đánh giá được duyệt
- **THEN** điểm và số lượt trên trang web đổi ngay

#### Scenario: Máy gửi rác
- **WHEN** ô bẫy có nội dung hoặc gửi quá giới hạn
- **THEN** không có dòng nào được lưu thêm

#### Scenario: Gửi hai lần cùng lúc
- **WHEN** một tài khoản gửi hai lần cùng lúc cho một sản phẩm
- **THEN** chỉ có một dòng

### Requirement: Duyệt và trả lời ở đơn vị gốc
Chỉ chủ hoặc người được cấp quyền đang làm ở đơn vị gốc MUST duyệt, từ chối, trả lời được; mỗi đánh giá MUST chỉ được trả lời một lần.

#### Scenario: Hai người cùng trả lời
- **WHEN** hai người bấm trả lời cùng lúc
- **THEN** một người được, người kia được báo đã trả lời

#### Scenario: Quản lý cửa hàng
- **WHEN** quản lý đang làm ở cửa hàng mở hoặc duyệt đánh giá
- **THEN** bị từ chối
