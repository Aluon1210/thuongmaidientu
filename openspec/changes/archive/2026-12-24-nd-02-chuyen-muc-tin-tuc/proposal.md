## Why

Tin tức chưa xếp được theo chủ đề (thẻ ND-02). Trang tin trên trang web (ND-03) cần chuyên mục để lọc bài.

## What Changes

- Màn hình "Chuyên mục" trong nhóm "Nội dung": tên, đường dẫn, chuyên mục cha, nhiều cấp.
- Tin tức chọn được nhiều chuyên mục; trang tĩnh thì không.
- Chuyên mục còn chuyên mục con hoặc còn bài (kể cả bài trong thùng rác) thì không xóa được, hệ thống nói lý do.

## Capabilities

### New Capabilities

Không có.

### Modified Capabilities

- `bai-viet-tin-tuc`: thêm chuyên mục tin tức.

## Impact

Mô hình và quy tắc phân quyền `ChuyenMuc`, tài nguyên quản trị mới, `BaiViet`, `BaiVietResource`, `AppServiceProvider`. Không đổi cấu trúc dữ liệu (bảng `chuyen_muc`, `bai_viet_chuyen_muc` đã có).
