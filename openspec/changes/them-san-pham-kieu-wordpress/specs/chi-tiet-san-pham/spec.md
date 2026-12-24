## ADDED Requirements

### Requirement: Hiện mô tả có định dạng

Trang sản phẩm MUST hiện định dạng và ảnh trong mô tả, và MUST lọc bỏ mã chạy được. Mô tả chữ thường MUST hiện nguyên văn kể cả ký tự đặc biệt.

#### Scenario: Mô tả có mã độc

- **WHEN** mô tả có thẻ mã lệnh hoặc thuộc tính chạy lệnh
- **THEN** trang hiện phần chữ, không có phần mã đó
