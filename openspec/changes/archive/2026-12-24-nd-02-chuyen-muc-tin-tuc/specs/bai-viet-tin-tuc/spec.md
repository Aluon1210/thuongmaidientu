## ADDED Requirements

### Requirement: Chuyên mục tin tức
Hệ thống MUST cho đặt chuyên mục theo quan hệ cha – con nhiều cấp, đường dẫn không trùng, và MUST không cho một chuyên mục làm cha của chính nó hay của cấp trên nó. Một tin tức MUST chọn được nhiều chuyên mục; trang tĩnh không có chuyên mục.

#### Scenario: Chọn cha thành vòng
- **WHEN** đặt chuyên mục cha là chính nó hoặc một chuyên mục con cháu của nó
- **THEN** bị từ chối

#### Scenario: Một bài nhiều chuyên mục
- **WHEN** soạn một tin tức và chọn hai chuyên mục
- **THEN** bài thuộc cả hai

### Requirement: Không xóa chuyên mục đang dùng
Hệ thống MUST không xóa chuyên mục còn chuyên mục con hoặc còn bài viết, kể cả bài trong thùng rác, và MUST nói lý do.

#### Scenario: Còn bài trong thùng rác
- **WHEN** xóa chuyên mục chỉ còn bài nằm trong thùng rác
- **THEN** không xóa được và thấy lý do
