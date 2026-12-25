# binh-luan-tin-tuc Specification

## Purpose

Quy định gửi, duyệt và trả lời bình luận dưới tin tức, và giữ kín email người gửi.

## Requirements

### Requirement: Bình luận tin tức phải duyệt mới hiện
Khách MUST bình luận được dưới tin tức đang hiện; bình luận MUST NOT hiện trước khi được duyệt. Email người gửi MUST NOT xuất hiện trên trang web, trong dữ liệu trả về hay nhật ký.

#### Scenario: Gửi rồi duyệt
- **WHEN** khách gửi bình luận hợp lệ
- **THEN** trang báo đã nhận, chờ duyệt; bình luận chỉ hiện sau khi được duyệt

#### Scenario: Trang tĩnh hoặc bài chưa hiện
- **WHEN** có yêu cầu gửi bình luận vào trang tĩnh, bản nháp hoặc bài chưa đến giờ đăng
- **THEN** máy chủ từ chối và không lưu gì

#### Scenario: Máy gửi rác
- **WHEN** ô bẫy có nội dung hoặc gửi quá giới hạn
- **THEN** không có dòng nào được lưu thêm

### Requirement: Duyệt bình luận cùng chỗ với đánh giá
Người có quyền bình luận đang làm ở đơn vị gốc MUST duyệt, từ chối và trả lời một lần được, ở cùng màn hình với đánh giá. Quyền đánh giá MUST NOT cho phép duyệt bình luận và ngược lại.

#### Scenario: Không có quyền
- **WHEN** quản lý cửa hàng hoặc người chỉ có quyền đánh giá mở thẳng `/admin/binh-luan`
- **THEN** bị từ chối
