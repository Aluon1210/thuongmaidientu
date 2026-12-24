## Why

Máy chủ đã lưu được bài viết nhưng văn phòng chưa có màn hình để soạn và đăng.

## What Changes

- Màn hình `/admin/bai-viet` cho tin tức và trang tĩnh: danh sách, soạn, sửa, thùng rác, khôi phục.
- Nút "Chèn ảnh từ kho" trong khung soạn nội dung.

**Tác nhân:** chủ doanh nghiệp, hoặc người được cấp quyền bài viết ở đơn vị gốc. **Tiêu chí nghiệm thu:** theo mục 1, 2, 3 của thẻ ND-01.

**Ngoài phạm vi:** chuyên mục (ND-02), hiện ra trang web (ND-03), đổi phần máy chủ.

## Năng lực bị đổi

- `bai-viet-tin-tuc`

## Ảnh hưởng

`app/Filament/Resources/BaiViet/` (mới), `SanPhamForm::chonAnh` thành hàm dùng chung, `config/filament-shield.php`, `tests/`. Không đổi dữ liệu.
