## MODIFIED Requirements

### Requirement: Xem trước tin tức đã lưu

Người có quyền sửa bài MUST xem trước được tin tức và trang tĩnh đã lưu mà không cần xuất bản. Đường dẫn xem trước MUST kiểm tra đăng nhập và quyền sửa trong ngữ cảnh đơn vị hiện hành, trả chỉ dẫn không lập chỉ mục và không lưu đệm dùng chung. Xem trước MUST không đổi trạng thái bài, không vào sơ đồ trang và chỉ hiển thị nội dung đã lưu.

#### Scenario: Xem trước bản nháp

- **WHEN** người có quyền sửa mở xem trước một tin tức hoặc trang tĩnh bản nháp đã lưu
- **THEN** thấy nội dung đã lọc và nhãn xem trước, nhận `X-Robots-Tag: noindex` cùng `Cache-Control: private, no-store`
- **Và** địa chỉ công khai của bài vẫn báo không tìm thấy

#### Scenario: Chưa lưu hoặc có thay đổi chưa lưu

- **WHEN** bài chưa được tạo hoặc người dùng đã sửa dữ liệu sau lần lưu gần nhất
- **THEN** màn hình nhắc lưu trước; việc xem trước không tự ghi hoặc công khai thay đổi

#### Scenario: Mở thẳng xem trước khi thiếu quyền

- **WHEN** khách chưa đăng nhập hoặc nhân viên thiếu quyền sửa mở thẳng đường dẫn xem trước
- **THEN** khách được đưa tới đăng nhập, nhân viên bị từ chối và không nhận nội dung bài

#### Scenario: Bài đã xóa hoặc là trang tĩnh

- **WHEN** mở xem trước tin tức hoặc trang tĩnh đang nằm trong thùng rác
- **THEN** nhận thông báo không tìm thấy

## ADDED Requirements

### Requirement: Cụm nút di chuyển khối trên điện thoại

Ở chiều rộng điện thoại, cụm nút di chuyển khối MUST nằm gọn ở lề phải và không ép vùng chữ thành cột hẹp.

#### Scenario: Soạn ở 375 điểm ảnh

- **WHEN** người viết chạm vào một đoạn văn trên màn hình rộng 375 điểm ảnh
- **THEN** ba nút xếp dọc bên phải, chữ dùng phần lớn bề rộng khung soạn và trang không cuộn ngang
