## Context

Bảng đã có. `NhomHang` đã có cách làm cha – con và chặn xóa, làm theo.

## Goals / Non-Goals

**Goals:** chuyên mục cha – con, một bài nhiều chuyên mục, chặn xóa kèm lý do.

**Non-Goals:** trang tin ngoài trang web (ND-03), chuyên mục cho trang tĩnh, cột và bộ lọc chuyên mục ở danh sách bài.

## Decisions

- **Nhiều cấp** (chủ chọn ngày 24/12/2026, khác nhóm hàng chỉ hai cấp). Ô chọn cha bỏ chính nó và cả nhánh con; lớp dữ liệu chặn lại lần nữa để không thành vòng.
- **Chặn xóa ở lớp dữ liệu** (sự kiện `deleting`), vì chủ doanh nghiệp vượt qua quy tắc phân quyền. Khóa ngoại trong cơ sở dữ liệu là lớp chặn cuối.
- **`baiViet()` không gồm thùng rác**, để ND-03 ghép `dangHien()` không lộ bài đã bỏ. Chỗ chặn xóa và đếm thì thêm `withTrashed()`.
- **Đổi tin tức thành trang tĩnh** thì gỡ hết chuyên mục.
- Quyền: `ChuyenMucPolicy` viết tay như `BaiVietPolicy`; mặc định chỉ chủ doanh nghiệp dùng được.

## Risks / Trade-offs

- Tên đầy đủ "Cha › Con" đọc lại bảng chuyên mục cho từng mục: ổn khi có vài chục chuyên mục.

## Đã duyệt

Chủ đồng ý kế hoạch ngày 24/12/2026.

## Kết quả thử ngày 24/12/2026

Trên `khoinghiep-con1.test`, tài khoản chủ: tạo chuyên mục cha rồi con (375 điểm ảnh), gắn cả hai vào bài nháp #1, lưu, mở lại vẫn còn hai chuyên mục và ảnh trong bài; danh sách chuyên mục ở 1440 điểm ảnh đếm đúng 1 bài; không cuộn ngang. Chưa bấm xóa trên trang thật (chặn xóa kiểm bằng `ChuyenMucTest`).
